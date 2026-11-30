import React from 'react';

/**
 * The API's host, where the contract and the Postman collection live. The server renders it into
 * data-api-host; the default is the one config/platform.php falls back to.
 */
export const ApiHostContext = React.createContext('api.wfskills.com');

export function useApiHost(): string {
    return React.useContext(ApiHostContext);
}
