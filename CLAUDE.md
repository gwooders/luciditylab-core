# Rules for agents

The rules for every personal repo (tickets, branches, git, guards, ClickUp, definition of done,
looking at the result) come from the agent harness and load in every session:
`~/.claude-personal/harness/rules.md`. This file adds this repo's own.

# Stack: website (Craft CMS 5)

PHP 8.2, Craft CMS 5, Twig, SCSS, JavaScript with Lenis, esbuild, MySQL 8 + Redis, local plugins
in `craftcms/local/` (form builder, asset registry, heading tag field, theme editor). No deploy
pipeline yet; George deploys.

The starting point every client site is forked from, and the home of the shared plugins in
`craftcms/local/`. A change here reaches every site that pulls core in later, so keep it generic
and say in the ticket comment what a site needs to do to take it.

## Commands
- Local stack: `cd craftcms && docker compose up -d` (DB host `db`; mail goes to Mailpit)
- Craft console: `cd craftcms && docker compose exec -T php php craft <command>`
- Build assets: `cd frontend && npm run build` (dev watch: `npm run dev`)
- Checks: `bash .claude/checks.sh`
- Local site: http://localhost:8000 (control panel `/admin`); Mailpit: http://localhost:8025
- Look at a page: `screenshot --url http://localhost:8000/<path>` (harness `bin/`, see the rules)

## Conventions
- Components are Twig macros/includes with SCSS partials; modules are Craft matrix blocks with
  their own template. Follow the structure already in `craftcms/templates/` and `frontend/src/scss/`.
- Colours, type and spacing come from the SCSS tokens (see the Setup tickets). No hard-coded
  hex values or font sizes in components.
- All motion respects `prefers-reduced-motion` (Lenis included). Initialise once, tear down on
  navigation.
- Content comes from Craft fields, never hard-coded in templates. Keep project config
  (`config/project/`) changes minimal and flag destructive field changes in the ticket comment.
- Accessibility: keyboard operable, visible focus, labelled form fields, real headings.
- Never run `craft db/restore`, `craft migrate/down`, or anything against a non-local database.
- Never pipe `craft` output into `head`, `grep -m` or anything else that stops reading early.
  Craft is killed mid-write and can leave project config half-written. Redirect it to a file
  and read that instead.
- Test emails go to Mailpit only. If the start-up note says `.env` sends real email, don't submit
  forms; ask George.
