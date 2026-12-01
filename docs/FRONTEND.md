# Frontend Architecture

## Current Stack

- **Styling:** Tailwind CSS 4 through Vite, with reusable Blade components.
- **Interactions:** Alpine.js and native browser APIs (DOM events, `fetch`, and HTML form controls).
- **Tables:** DataTables 3 through its non-jQuery API.
- **Calendar:** FullCalendar 6 through npm modules.
- **Charts and icons:** Chart.js and Font Awesome are bundled from npm with Vite.
- **Page behavior:** Shared interactions and page-specific modules are loaded
  from `resources/js`; Blade passes page configuration through data attributes
  or JSON script elements.

The application no longer loads Bootstrap, jQuery, jQuery UI, or Moment.js. The
unused Glyphicons component and font assets have also been removed. Some
reporting views retain inline styles for print layouts; preserve those when
refactoring their screens.

## Build

Vite builds the CSS and JavaScript entries in `vite.config.js`:

```sh
npm run build
```

## Guidelines

- Build new UI with Tailwind utilities and the existing Blade components.
- Use Alpine.js for small declarative interactions and native DOM/fetch APIs for
page-specific behavior.
- Prefer native HTML inputs and controls when they provide the required UX.
- Give icon-only controls accessible names, use buttons for disclosure actions,
  and keep their `aria-expanded` state synchronized with the visible content.
- Provide a skip link to the page's main content and visible keyboard focus for
  navigation controls.
- Add JavaScript libraries through npm and Vite; avoid reintroducing legacy CDN
dependencies or jQuery-based plugins.
- Keep executable JavaScript in Vite modules rather than inline Blade scripts.
