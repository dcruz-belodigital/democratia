---
title: Language and theme
section: Preferences
summary: Switching language and theme, how each is remembered, and how to add another language.
---

Democratia ships in English and European Portuguese, with light, dark and system themes. Both are
independent: changing one never changes the other.

## Switching

Both live in the **account menu**, at the top right — the same two controls whether or not you are signed
in. Theme is a segmented light / dark / system control; language is a list with the current choice
checked.

They are ordinary form posts, so each works with JavaScript disabled. The menu panel itself needs Alpine
to open, so the same two controls also sit on your account page, which is the path to them without
JavaScript.

Changing either preference returns you to the page you were on.

## How the language is remembered

The active language is resolved in this order, first match winning:

1. **Your account preference**, if you are signed in.
2. **An explicit choice this session**, for visitors without an account.
3. **A long-lived cookie**, so that choice survives a return visit.
4. **The application default**, English.

Because a signed-in choice lives on the account, it follows you to every device you sign in from.

URLs are not localised. `/polls/abc123` is the same address in both languages, so a link works for
whoever you send it to and they see it in their own language.

## What is translated

Everything a person reads: navigation, buttons, headings, empty states, validation messages,
authentication messages, emails, notifications, phase names, voting method names, date descriptions,
countdown labels, accessibility text and error pages.

Dates and numbers follow the language too. So do plurals — "1 opção" and "4 opções" are both correct,
which needs more than appending an "s".

Two things stay in English by design: values stored in the database, and anything a developer reads
(class names, route names, log messages).

**These documentation pages are translated page by page.** The user-facing pages are available in both
languages; the installation, configuration and developer pages are English only. A page with no
translation is shown in English with a notice saying so, and the collection never shortens — every page
stays reachable in every language, which is what makes translating them one at a time possible. The
changelog is fully translated.

## How the theme is remembered

The same way: your account preference if signed in, otherwise a long-lived cookie.

Three modes:

- **Light** — always light.
- **Dark** — always dark.
- **Match system** — follows your operating system setting, and changes with it. This is the default.

## No flash of the wrong theme

The theme is decided by the server and written into the page's opening tag, so the correct palette is in
the very first byte of HTML. There is no moment at which the wrong colours could paint.

This is worth explaining because most sites do it differently. The usual approach is a small script that
reads local storage before the page renders, which works but forces you to allow inline scripts in your
Content Security Policy. Democratia has no such script: in light or dark mode the server states the
choice, and in system mode it states nothing and lets a CSS media query decide.

The practical consequence: **the theme needs no `script-src` exception, no nonce and no hash.**

## Colour and contrast

Every colour comes from a named token — surface, text, muted text, border, accent, success, warning,
danger, focus ring — defined once for light and once for dark. A screen is written once and works in
both themes; there is no second copy of any page.

Focus rings are the same treatment everywhere and always visible, in both themes. Contrast was chosen
against WCAG AA for body text.

## Adding another language

1. Copy `lang/en` to `lang/<code>` and translate the values. Leave the keys alone.
2. Add the locale to `config/democratia.php`, with its Carbon and Intl variants — those use underscores,
   like `fr_FR`:

   ```php
   'fr' => ['label' => 'Français', 'carbon' => 'fr', 'intl' => 'fr_FR'],
   ```

3. Optionally add `resources/markdown/documentation/<code>` for translated documentation. Any page you
   do not translate falls back to English.
4. Run the translation tests:

   ```bash
   php artisan test --filter=Translation
   ```

   They will name every key you missed and every value still in English.

Nothing else needs changing. The switcher, the account preference and the locale middleware all read
that config entry.

> **One trap worth knowing.** Laravel's plural rules are keyed by underscored locale codes like `pt_PT`,
> while Democratia uses the hyphenated form `pt-PT` for its locale and its directory. A small adapter
> bridges the two. Without it, every Portuguese plural would silently fall back to the singular — the
> kind of bug that looks like a typo for months.
