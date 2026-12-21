# OAuth 2.0 Connector — Render deployment

The OAuth 2.0 Authorization Code + PKCE (S256) connector is included in this repository.

## PHP runtime

Deploy this repository to Render as a **Web Service using the Docker runtime**. The repository now includes a PHP 8.2 Apache `Dockerfile`. Do not deploy it as a Static Site: the `.php` endpoints must execute on the server.

## Required Render environment variables

Set these under the Render service's **Environment** settings:

- `FIREBASE_SERVICE_ACCOUNT_JSON`: the complete Firebase service-account JSON for project `waec2026jamb2027`. Store it only as a Render secret/environment variable. Never commit it to GitHub or expose it in browser code.
- `FLEXI_OAUTH_ADMIN_EMAILS`: comma-separated email addresses allowed to administer OAuth clients; or
- `FLEXI_OAUTH_ADMIN_UIDS`: comma-separated Firebase Auth UIDs allowed to administer OAuth clients.

At least one of the two admin allowlists must include the Firebase account used by the platform administrator.

The Firebase service account needs Firestore access to the connector collections and user profile/CBT result records. Grant only the permissions required by the connector.

## Connector pages and endpoints

- `connect.php`: platform consent screen; the user must already be signed in with the existing Firebase account.
- `oauth-admin.php`: register platforms, manage redirect URIs/scopes, and revoke/manage client registrations.
- `oauth-admin-api.php`: authenticated admin API.
- `oauth-client-info.php`: public registered-client metadata.
- `oauth-authorize.php`: creates one-time authorization codes and enforces PKCE S256.
- `oauth-token.php`: exchanges authorization codes for access tokens.
- `oauth-revoke.php`: revokes access tokens.
- `oauth-api.php?resource=me`: returns the authorising user's profile when `profile:read` is granted.
- `oauth-api.php?resource=attempts`: returns the authorising user's latest 25 CBT attempts when `attempts:read` is granted.

Supported scopes include `profile:read`, `results:read`, and `attempts:read`. The attempts endpoint scopes records to the UID in the verified access token; a client cannot supply another user's UID.

## Important deployment checks

1. Configure the environment variables in Render and redeploy.
2. Open `/oauth-admin.php` and sign in with an authorised Firebase admin account.
3. Register the third-party platform with its exact redirect URI(s) and allowed scopes.
4. Test the full consent, callback, PKCE token exchange, and API flow with a test account before production use.
5. Existing access tokens do not gain newly added scopes; users must authorise again to receive them.

This repository move copies the connector code. It does not itself configure Render secrets, register a Render service, or prove that a live OAuth exchange has succeeded.
