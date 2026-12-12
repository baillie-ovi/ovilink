# Security policy

## Reporting a vulnerability

Please **do not open a public issue** for security problems.

Report it privately through GitHub: open the repository's **Security** tab and
choose **Report a vulnerability**. Include:

- a description of the issue and its impact,
- steps to reproduce (a proof of concept if you have one),
- the OviLink version (`VERSION` file) and database you tested.

You'll get an acknowledgement within 3 working days and a status update at least
every 7 days. We aim to release a fix within 30 days for high-severity issues and
will credit you in the release notes unless you prefer otherwise. Please give us
reasonable time to release a fix before disclosing publicly.

## Supported versions

Only the latest release receives security fixes.

## Scope

In scope: the code in this repository. Out of scope: third-party hosting
configuration, denial-of-service by volume, findings that need a compromised
admin account or server, and missing headers already covered by the CSP.

## Hardening built in

See [docs/security.md](docs/security.md) for the security model: password hashing,
CSRF, CSP, tenant isolation, upload re-encoding, SSRF protection, rate limiting
and custom-domain routing.
