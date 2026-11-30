<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Contractor;

use App\Actions\Contractors\RequestProfileChangeAction;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class PublicProfileController extends Controller
{
    public function __construct(
        private readonly RequestProfileChangeAction $requestProfileChangeAction,
    ) {}

    public function edit(Request $request): View
    {
        $user = $request->user();
        $company = $user?->companies()->first();

        $companyProfile = [];

        if ($company !== null) {
            $companyProfile = [
                'id' => $company->id,
                'name' => $company->name ?? '',
                'slug' => $company->public_slug ?? Typed::string($company->getMeta('public_slug', '')),
                'bio' => Typed::string($company->getMeta('public_bio', '')),
                // What customers see: the business line and inbox, never the owner's own
                // phone or sign-in email unless the pro types them in themselves.
                'phone' => Typed::string($company->getMeta('public_phone', $company->business_phone ?? '')),
                'email' => Typed::string($company->getMeta('public_email', $company->business_email ?? '')),
                'services' => $this->metaArray($company, 'public_services'),
                'facebook_url' => Typed::string($company->getMeta('facebook_url', '')),
                'instagram_url' => Typed::string($company->getMeta('instagram_url', '')),
                'youtube_url' => Typed::string($company->getMeta('youtube_url', '')),
                'gallery_urls' => $this->metaArray($company, 'gallery_urls'),
            ];
        }

        return view('web.portal.contractor.public-profile', [
            'companyProfile' => $companyProfile,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        $company = $user?->companies()->first();

        if (($user === null) || ($company === null)) {
            return response()->json(['error' => 'No company on file'], 422);
        }

        $data = ValidInput::of($request->all(), [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'min:3', 'max:80', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('companies', 'public_slug')->ignore($company->id)],
            'bio' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:191'],
            'services' => ['nullable', 'array', 'max:20'],
            'services.*' => ['string', 'max:80'],
            'facebook_url' => ['nullable', 'url', 'max:255'],
            'instagram_url' => ['nullable', 'url', 'max:255'],
            'youtube_url' => ['nullable', 'url', 'max:255'],
        ], [
            'slug.unique' => 'That public URL is already taken. Try a different one.',
            'slug.regex' => 'The public URL may only contain lowercase letters, numbers and hyphens.',
        ]);

        $result = $this->requestProfileChangeAction->execute($user, $company, ['name' => trim(Typed::string($data['name'] ?? null))]);

        $this->savePublicProfile($data, $company);

        return response()->json([
            'saved' => true,
            'name_queued' => (bool) ($result['queued'] ?? false),
        ]);
    }

    /**
     * The public page's address, bio, contacts, links and services.
     *
     * @param  array<string, mixed>  $data
     */
    private function savePublicProfile(array $data, Company $company): void
    {
        $slug = $data['slug'] ?? null;
        $company->public_slug = Typed::filled($slug);
        $company->save();

        if ($company->public_slug !== null) {
            $company->setMeta('public_slug', $company->public_slug);
        } else {
            $company->deleteMeta('public_slug');
        }

        $company->setMeta('public_bio', trim(Typed::string($data['bio'] ?? '')));
        $company->setMeta('public_phone', trim(Typed::string($data['phone'] ?? '')));
        $company->setMeta('public_email', trim(Typed::string($data['email'] ?? '')));
        $company->setMeta('facebook_url', trim(Typed::string($data['facebook_url'] ?? '')));
        $company->setMeta('instagram_url', trim(Typed::string($data['instagram_url'] ?? '')));
        $company->setMeta('youtube_url', trim(Typed::string($data['youtube_url'] ?? '')));

        $services = array_values(array_filter(array_map(
            static fn (mixed $s): string => trim(Typed::string($s)),
            Typed::list($data['services'] ?? null),
        ), static fn (string $s): bool => $s !== ''));
        $company->setMeta('public_services', json_encode($services));
    }

    /** @return array<array-key, mixed> */
    private function metaArray(Company $company, string $key): array
    {
        $raw = $company->getMeta($key);

        if (is_array($raw)) {
            return $raw;
        }

        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return [];
    }
}
