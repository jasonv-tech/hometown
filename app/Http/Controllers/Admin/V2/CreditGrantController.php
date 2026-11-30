<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Actions\Credits\GrantContractorCreditsAction;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** The team gives a pro credits for the app, with a reason, valid for a year. */
final class CreditGrantController extends Controller
{
    public function __invoke(Request $request, GrantContractorCreditsAction $grant): RedirectResponse
    {
        $data = ValidInput::of($request->all(), [
            'email' => ['required', 'email', 'exists:users,email'],
            'credits' => ['required', 'integer', 'min:1', 'max:100000'],
            'note' => ['required', 'string', 'min:3', 'max:200'],
        ]);
        $user = User::query()->where('email', ($data['email'] ?? null))->firstOrFail();
        $grant->execute($user, Typed::int($data['credits'] ?? null), 'promotional', 'admin', 'panel-'.Str::ulid(), now()->addYear());

        return back()->with('success', number_format(Typed::int($data['credits'] ?? null))." credits given to {$user->email}.");
    }
}
