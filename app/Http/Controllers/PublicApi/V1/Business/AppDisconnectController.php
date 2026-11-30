<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicApi\V1\Business;

use App\Actions\Oauth\UninstallAppAction;
use App\Exceptions\PublicApi\Problem;
use App\Http\Controllers\PublicApi\V1\Business\Concerns\ServesTheBusiness;
use App\Models\Oauth\OauthAppInstall;
use Illuminate\Http\Response;

/** POST /v1/app/disconnect: an app ends its own access to the pro it acts for. */
final class AppDisconnectController
{
    use ServesTheBusiness;

    public function __invoke(UninstallAppAction $uninstall): Response
    {
        $subject = $this->subject();
        $install = $subject->installId === null ? null : OauthAppInstall::query()->find($subject->installId);
        if (! $install instanceof OauthAppInstall) {
            throw Problem::make('invalid_request', 'Only an app with an OAuth token can disconnect itself.');
        }

        $uninstall->execute($install);

        return response()->noContent();
    }
}
