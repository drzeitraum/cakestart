# Demo-Anwendung

Die [Live-Demo](https://demo.cakestart.dev/) veranschaulicht Sections, Layout-Vererbung, Cells und Anwendungs-Collections. Products und News sind unabhängige Beispiele für normales CakePHP-MVC.

Zur Installation siehe [Installation — Schnellstart: Demo-Website](installation.md).

## Beispiele erkunden

| URL | Beispiel |
| --- | --- |
| `/` | Startseite mit Cells |
| `/catalog/` | Verschachtelte Sections und Kategorien |
| `/catalog/electronics/` | Produkte mit Detail-Suffix `.html` |
| `/catalog/computers/` | Produkte mit Detail-Suffix `.php` |
| `/catalog/accessories/` | Produkte mit Detail-Suffix `.aspx` |
| `/news/` | News-Collection |
| `/about/` | Layout-Vererbung |

Die Suffixe sind Routing-Beispiele, keine separaten Skript-Engines. Öffnen Sie Sections in Admin, um Products und News zu bearbeiten. Die Demo ist kein Checkout- oder Zahlungssystem für E-Commerce.

Quellcode: [cakestart-demo](https://github.com/drzeitraum/cakestart-demo).

Im RC3-Entwicklungsstand verwenden die öffentlichen Layouts und Collection-Listen der Demo die [Developer API](api.md) für Navigation, Breadcrumbs, SEO und URLs. Controller und Cells bleiben gewöhnliche CakePHP-Beispiele. Die Demo-Templates zeigen die praktische Verwendung.
