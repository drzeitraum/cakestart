# Compatibility and scope

| Environment | Status |
| --- | --- |
| CakePHP 5.4.5+ (5.4 branch) | Required |
| PHP 8.5 + MySQL 8 | Core and demo CI passed; demo installed against a fresh database in CI |
| PHP 8.2 | Core and demo CI passed; both public RC1 packages installed on a clean server without development dependencies; admin sign-in verified |
| MariaDB | Not yet verified |

The current public release is `1.0.0-RC1`. These checks do not constitute exhaustive production or compatibility testing.

CakeStart manages one site per application. Business workflows, checkout, payments, automatic redirects and project-specific content translation are application concerns. The Admin interface is currently English; full localization is not included.

See [Installation](installation.md) and [Security](security.md).
