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

The application no longer loads Bootstrap, jQuery, jQuery UI, or Moment.js. Some
older templates may still contain Bootstrap-style class names; these are not
backed by a Bootstrap stylesheet and should be migrated when their UI is next
refactored.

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
- Add JavaScript libraries through npm and Vite; avoid reintroducing legacy CDN
dependencies or jQuery-based plugins.
- Keep executable JavaScript in Vite modules rather than inline Blade scripts.
