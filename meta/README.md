# Meta

This directory holds project metadata that is not part of the runtime application:

- `meta/docs/` — architecture, migration, UI, production-readiness and local-server documentation. The [mobile-first LMS and installable PWA proposal](docs/MOBILE-FIRST-PWA-TRANSFORMATION-PLAN.md) covers small-phone access and remains pending implementation approval. See [`meta/docs/README.md`](docs/README.md).
- `meta/scripts/` — local Apache/systemd helper scripts and templates. The local server toggle is [`meta/scripts/lms-server`](scripts/lms-server).

Application code lives at the project root (`Controller/`, `Model/`, `Repository/`, `Security/`, `Service/`, `Support/`, `Command/`, `Form/`, `Integration/` and `Kernel.php`); there is no `src/` directory.
