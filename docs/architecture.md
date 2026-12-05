# Architecture

CakeStart adds CMS features to a normal CakePHP application. One application manages one site.

| Plugin | Application |
| --- | --- |
| Sections and Layout metadata | Frontend templates and design |
| Section Cell configuration | Cell classes and templates |
| Admin shell, login, RBAC | Business controllers, Tables and Entities |
| CMS routing, SEO, Sitemap | Business rules and custom routes |

## How a page is built

```text
URL → Section → content or application controller
              → Section Cells → Layout chain → response
```

For example, `/about/` can contain editable HTML, while `/catalog/` calls a Products controller. Both use the same Section tree and can share a Layout.

- [Sections](sections.md) define the site structure and URL segments.
- [Layouts](layouts.md) wrap the page in application-owned elements.
- [Cells](cells.md) add reusable blocks implemented with CakePHP Cells.
- [Collections](collections.md) connect application records to a Section and its Admin workspace.

Use standard CakePHP MVC and ORM for the application. CakeStart does not replace them with a generic content-type engine.
