# Security and privacy

- Invitation/administrator permissions must be checked on the server. They derive from local private configuration, never the original author's email address.
- Accounts, loans, messages, notes and photographs are personal information. Never commit production data or screenshots showing real individuals, account IDs, emails or private loans.
- `config.php`, API keys, SMTP/database passwords, Android signing keys and APK packages are not part of this source distribution. A private GitHub repository does **not** make committed secrets safe.
- `public/` is the only web document root. Keep source PHP, vendor code, SQL, scripts and private uploads out of it.
- Test the public community catalogue's permission boundaries and the share/unshare toggle before deploying a change. Existing user consent and privacy notices must match the instance's actual sharing behavior.
- Registration and password reset use email. An operator must provide accurate privacy information and valid contact details before admitting users.
- This snapshot has not received a full independent penetration test. No guarantee of regulatory compliance is implied.

To report a vulnerability, contact the repository operator privately rather than publishing credentials or exploit details in an issue.
