Explore this entire codebase thoroughly, then create documentation so any AI
coding agent can understand this project quickly. This is the WEB ADMIN PANEL
(Laravel 13 + Filament 5). Its related project is a MOBILE APP (Laravel 13 +
NativePHP Mobile) at [../school-epresence-mobile].

Do not modify application source code. Only create or update documentation.

IMPORTANT, Laravel Boost is installed:
- Use the Boost MCP tools to ground your findings instead of guessing: app
  info (versions/packages), list routes, database schema, and search docs
  when you need to verify Laravel/Filament 5 behavior.
- Do NOT edit the auto-generated Boost block inside CLAUDE.md/AGENTS.md
  (the <laravel-boost-guidelines> section). Add project-specific rules in
  .ai/guidelines/project.md instead, so `boost:update` won't overwrite them.
  Outside the Boost block, keep CLAUDE.md/AGENTS.md short and add links to
  the docs below.

Create:

1. .ai/guidelines/project.md (under 80 lines)
   - What this project is and who uses it (2-3 sentences)
   - Panel setup: panel providers, auth guard, path, key plugins
   - Folder conventions actually used (Resources, Pages, Widgets, Clusters,
     RelationManagers, Actions, Policies, Enums, Services)
   - Conventions observed: how forms/tables are defined, naming, how
     permissions are enforced (policies / roles package if any)
   - Commands: dev, test, lint/format, build assets
   - Rule: "When you add or change a feature, API route, or data model,
     update the matching file in docs/ in the same change."
   - "Related project" section: mobile app path, what is shared (API,
     auth, data model), and "record API changes in docs/CHANGELOG-API.md"

2. docs/features.md
   Start with a navigation tree (Filament navigation groups > resources >
   pages), then one section per menu item:
   - Purpose
   - Resource/page class and file path
   - Form fields, table columns, filters, and custom actions/bulk actions
   - Relation managers and widgets
   - Roles/permissions allowed (policies)
   - Related models, jobs, notifications, events it triggers
   - API endpoints it relates to
   - Mobile app impact (what the app user sees or receives because of it)
   - Status (done / partial / TODO) only if clear from code

3. docs/api-contract.md
   Use the route list tool. For every API route the mobile app can call:
   method, path, middleware/auth (Sanctum, etc.), controller, request
   validation rules, response shape (resources), error format, rate limits.

4. docs/data-model.md
   Use the database schema tool. Tables, key columns, relationships, enums,
   soft deletes, and which models are exposed through the API.

5. docs/integrations.md
   Notifications/push (FCM/APNs), queues, scheduled jobs, webhooks, storage,
   third-party services that affect the mobile app.

6. docs/CHANGELOG-API.md
   Header and entry format only, empty for now.

Rules:
- Base everything on actual code and Boost tool output. If unclear, write
  "UNCLEAR: <what to verify>" instead of guessing.
- Be concise: tables and bullets, not prose.
- At the end, list what you created and every UNCLEAR item.