<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Public;

use App\Http\Controllers\Controller;
use App\Http\Support\RequestedPlugins;
use App\Http\Support\SeoFor;
use App\Mail\PluginRequestBuilderMail;
use App\Mail\PluginRequestSubmittedMail;
use App\Models\Store\PluginRequest;
use App\Models\Store\PluginRequestBuilder;
use App\Models\Store\PluginRequestVote;
use App\Support\TeamInbox;
use App\Support\Typed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Honeypot\Honeypot;

/**
 * The live side of /requests: people vote for what they want, ask for what is missing, and developers say they will
 * build one. Jason, 10-nov: the requests site is "central to our marketing plan".
 */
final class PluginRequestsController extends Controller
{
    /** Votes, developers and the approved requests people sent, for the page to lay over its curated list. */
    public function feed(Request $request): JsonResponse
    {
        $voter = self::voterOf($request);

        return response()->json([
            'items' => RequestedPlugins::submitted(),
            'votes' => (object) RequestedPlugins::votes(),
            'builders' => (object) RequestedPlugins::builders(),
            'voted' => PluginRequestVote::query()->where('voter', $voter)->pluck('slug')->all(),
        ])->header('Cache-Control', 'no-store');
    }

    /** "I want this": once per person, so a second tap keeps the count. */
    public function vote(Request $request, string $slug): JsonResponse
    {
        abort_unless(RequestedPlugins::exists($slug), 404);

        PluginRequestVote::query()->firstOrCreate(['slug' => $slug, 'voter' => self::voterOf($request)]);

        return response()->json(['slug' => $slug, 'votes' => PluginRequestVote::query()->where('slug', $slug)->count(), 'voted' => true]);
    }

    /** Ask for an app or plugin that is not on the list. It waits for the team's OK before it shows. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:80'],
            'text' => ['required', 'string', 'min:10', 'max:600'],
            'side' => ['required', 'in:pros,web'],
            'kind' => ['required', 'in:app,plugin'],
            'category' => ['nullable', 'string', 'max:60'],
            'requester_name' => ['required', 'string', 'max:80'],
            'requester_email' => ['required', 'email', 'max:190'],
        ]);

        $row = PluginRequest::query()->create([
            ...$data,
            'name' => trim(Typed::string($data['name'])),
            'slug' => self::freeSlug(Typed::string($data['name'])),
            'status' => PluginRequest::PENDING,
        ]);

        Mail::to(TeamInbox::addresses())->send(new PluginRequestSubmittedMail($row));

        return response()->json(['sent' => true], 201);
    }

    /** "I'll build this": who, how to reach them and where their work is. The team writes back. */
    public function build(Request $request, string $slug): JsonResponse
    {
        $row = RequestedPlugins::find($slug);
        abort_if($row === null, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:190'],
            'link' => ['nullable', 'url', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $builder = PluginRequestBuilder::query()->create([...$data, 'slug' => $slug]);
        Mail::to(TeamInbox::addresses())->send(new PluginRequestBuilderMail($builder, Typed::string($row['name'])));

        return response()->json(['sent' => true, 'builders' => PluginRequestBuilder::query()->where('slug', $slug)->count()], 201);
    }

    /** The approve or reject link in the team's email. Signed, so only that email can use it. */
    public function moderate(PluginRequest $pluginRequest, string $decision): Response
    {
        $pluginRequest->update(['status' => $decision === 'approve' ? PluginRequest::APPROVED : PluginRequest::REJECTED]);

        $message = $decision === 'approve'
            ? "Approved. \"{$pluginRequest->name}\" is on ".url('/requests/'.$pluginRequest->slug).'.'
            : "Rejected. \"{$pluginRequest->name}\" won't show on the requests page.";

        return response($message, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /** One request's own page, to share and to be found: what it is, how many want it, and a way to take it. */
    public function show(string $slug, Honeypot $honeypot): View
    {
        $row = RequestedPlugins::find($slug);
        abort_if($row === null, 404);

        return view('web.layouts.public', [
            'seo' => SeoFor::request($row),
            'honeypot' => self::honeypotOf($honeypot),
            'requestDetail' => [
                'item' => $row,
                'votes' => PluginRequestVote::query()->where('slug', $slug)->count(),
                'builders' => PluginRequestBuilder::query()->where('slug', $slug)->count(),
                'related' => RequestedPlugins::related($row, 6),
            ],
        ]);
    }

    /** The honeypot fields a public form has to send back, or null when the check is off. */
    public static function honeypotOf(Honeypot $honeypot): ?array
    {
        return $honeypot->enabled() ? [
            'name' => $honeypot->nameFieldName(),
            'valid_from_field' => $honeypot->validFromFieldName(),
            'valid_from' => $honeypot->encryptedValidFrom(),
        ] : null;
    }

    /** The account when someone is signed in, otherwise where the vote came from, hashed so no address is stored. */
    private static function voterOf(Request $request): string
    {
        $id = $request->user()?->getAuthIdentifier();
        if ($id !== null) {
            return 'user:'.Typed::string($id);
        }

        return hash('sha256', Typed::string(config('app.key')).'|'.Typed::string($request->ip()).'|'.Typed::string($request->userAgent()));
    }

    /** A slug no curated or sent request has yet. */
    private static function freeSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name), 100, '') ?: 'request';
        $slug = $base;
        for ($n = 2; RequestedPlugins::find($slug) !== null || PluginRequest::query()->where('slug', $slug)->exists(); $n++) {
            $slug = "{$base}-{$n}";
        }

        return $slug;
    }
}
