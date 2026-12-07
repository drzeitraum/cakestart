# Demo application

The [live demo](https://demo.cakestart.dev/) illustrates Sections, Layout inheritance, Cells and application Collections. Products and News are independent examples of standard CakePHP MVC.

To install the demo, follow [Installation — Quick start: demo site](installation.md).

## Explore the examples

| URL | Example |
| --- | --- |
| `/` | Home with Cells |
| `/catalog/` | Nested Sections and categories |
| `/catalog/electronics/` | Products with `.html` detail suffix |
| `/catalog/computers/` | Products with `.php` detail suffix |
| `/catalog/accessories/` | Products with `.aspx` detail suffix |
| `/news/` | News Collection |
| `/about/` | Layout inheritance |

The suffixes are routing examples, not separate script engines. Open Sections in Admin to edit Products and News. The demo is not an ecommerce checkout or payment system.

Source: [cakestart-demo](https://github.com/drzeitraum/cakestart-demo).

In the RC3 development build, the demo public layouts and collection lists use the [Developer API](api.md) for navigation, breadcrumbs, SEO and URLs. Controllers and Cells remain ordinary CakePHP examples. See the demo templates for practical usage.
