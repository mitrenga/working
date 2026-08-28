# Working…

A minimal, single-file **"Working…"** placeholder page — a sibling of the
*underconstruction* project, but with **no text and no UI at all**. It is meant
for URLs that unfortunately have to serve something but should show practically
nothing: the visitor only gets a nice animated SVG factory scene.

The whole site lives in `index.php` — HTML, CSS and the animation together,
no dependencies, no JavaScript.

## The scene

- Two boxes ride a conveyor belt across the hall; the belt visibly runs and
  stops in sync with them.
- Each box is squashed twice: press 1 flattens it to 55 % of its height,
  press 2 to 28 %, then it leaves to the right (a stack of finished flat
  boxes waits by the wall).
- The presses strike with a puff of steam, driven by spinning gears on their
  crossbeams; large decorative gears turn slowly in the background.
- Blinking warning beacons, flickering control-panel LEDs and hall windows
  lighting up complete the scene.
- One production cycle takes 14 s; the two boxes run half a cycle apart, so a
  press strikes roughly every 3.5 s.
- Everything respects `prefers-reduced-motion` (the animation is disabled).

## Search engines

Same maintenance-mode signalling as *underconstruction*: the page answers with
**HTTP 503 + `Retry-After`** (the standard "temporarily down, keep the old
index" signal) and is excluded from indexing via `X-Robots-Tag` and a `robots`
meta tag.

## Deployment

Upload `index.php` to any PHP-capable host (PHP is only used to send the
503/noindex headers). No build step, no writable files, nothing to configure.

## License

[GNU GPL v3](LICENSE)
