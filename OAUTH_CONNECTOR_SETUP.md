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
- `FLEXI_OAUTH_ADMIN_EMAILS` or `FLEXI_OAUTH_ADMIN_UIDS` (recommended): comma-separated list of administrators allowed to register/manage Agents. If either is configured, it is authoritative. If neither is configured, the backend checks the existing Firestore `admins/{uid}` record used by the F.E.CAdminpanel login.
- `FLEXI_OAUTH_ALLOWED_ORIGINS` (optional): comma-separated exact browser origins. If unset, the backend allows only `https://flexisystems2000.github.io`, the origin used by this GitHub Pages admin panel. Do not include a path and do not use `*`.

The OAuth server enforces exact-origin CORS for browser preflight and API calls. Do not expose the service-account JSON or client secrets in frontend files.

## F.E.CAdminpanel

The dashboard now links to `oauth-admin.html`. The page uses the existing Firebase project and sends the signed-in admin's Firebase ID token to:

`https://flexieduconsult.com.ng/oauth-admin-api.php`

The frontend registers public clients using Authorization Code + PKCE. Public Agents do not receive a client secret.

## Before announcing availability

1. Confirm the PHP host has the Firebase service-account JSON environment variable.
2. Optionally configure an explicit connector-admin email/UID allowlist; otherwise, ensure authorised administrators have their existing Firestore `admins/{uid}` record.
3. Optionally set `FLEXI_OAUTH_ALLOWED_ORIGINS` if the admin panel is moved to another origin.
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
