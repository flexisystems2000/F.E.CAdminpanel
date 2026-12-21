# Flexi OAuth Connector deployment notes

## Flow now implemented

- Admins use the **Connected Platforms** page inside F.E.CAdminpanel to register approved Agents.
- Users are sent to the public connector page: `https://flexieduconsult.com.ng/connect.php`.
- The connector checks Firebase Authentication. If the user is signed out, it sends them to `login.php?redirect=...`.
- The public login page now returns both existing users and newly registered users to the original connector request.
- The user approves the requested scopes. The connector issues a short-lived authorisation code and redirects to the exact registered callback URL.
- The Agent exchanges the code with PKCE S256 at `/oauth-token.php`.

## Repositories

- Admin frontend: `flexisystems2000/F.E.CAdminpanel` (HTML/CSS/JavaScript only).
- Public website and OAuth PHP endpoints: `flexisystems2000/flexieduconsults`.

## PHP host environment

Configure these on the PHP host serving `flexieduconsult.com.ng`:

- `FIREBASE_SERVICE_ACCOUNT_JSON`: service-account JSON for Firebase project `waec2026jamb2027`. Keep this secret on the server only.
- `FLEXI_OAUTH_ADMIN_EMAILS` or `FLEXI_OAUTH_ADMIN_UIDS`: comma-separated list of the administrators allowed to register/manage Agents.
- `FLEXI_OAUTH_ALLOWED_ORIGINS`: comma-separated exact origin(s) of the deployed F.E.CAdminpanel frontend, including scheme and port if any. Example format: `https://your-admin-host.example`. Do not include a path and do not use `*`.

The OAuth server now enforces this origin allowlist for browser preflight and API calls. Do not expose the service-account JSON or client secrets in frontend files.

## F.E.CAdminpanel

The dashboard now links to `oauth-admin.html`. The page uses the existing Firebase project and sends the signed-in admin's Firebase ID token to:

`https://flexieduconsult.com.ng/oauth-admin-api.php`

The frontend registers public clients using Authorization Code + PKCE. Public Agents do not receive a client secret.

## Before announcing availability

1. Confirm the exact live F.E.CAdminpanel origin and add it to `FLEXI_OAUTH_ALLOWED_ORIGINS` on the PHP host.
2. Add the authorised administrator email(s) or UID(s) to the PHP host's admin allowlist.
3. Confirm the PHP host has the Firebase service account JSON environment variable.
4. Test registration, disabled-client rejection, login return (including signup), callback URI matching, code expiry/single-use, PKCE exchange, and token revocation.
5. Verify that the PHP OAuth files are actually deployed to the public PHP host. The Render service named `flexieduconsult` was found configured as Node.js, so it must not be treated as the PHP OAuth host without a deliberate runtime migration.

## Public endpoints

- Connector UI: `/connect.php`
- Public client metadata: `/oauth-client-info.php`
- User authorisation: `/oauth-authorize.php`
- Token exchange: `/oauth-token.php`
- Admin platform management: `/oauth-admin-api.php`
- User data API: `/oauth-api.php`
- Token revocation: `/oauth-revoke.php`
