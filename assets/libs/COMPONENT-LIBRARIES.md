# Local Component libraries

For a fresh checkout, run `npm --prefix assets/libs ci --ignore-scripts` and `npm --prefix assets/libs run build` from the plugin root. Include the generated library directories and licenses in the plugin release. The optional build argument is an alternate output directory for verifying a clean distribution. WordPress loads the built copies locally. The build uses the lockfile and applies the two compatibility changes described below.

The runtime uses files in this distribution and WordPress core registrations. The bundled upstream copies and their redistributable license texts are listed below.

| Directory | Release and upstream | Local changes |
|---|---|---|
| ace | ace-builds 1.39.1, BSD. [Upstream](https://github.com/ajaxorg/ace-builds/tree/v1.39.1) | Browser core, local modes, themes and workers from the minified no-conflict distribution |
| coloris | @melloware/coloris 0.25.2, MIT. [Upstream](https://github.com/melloware/coloris-npm) | UMD script and CSS from the project's pinned package |
| dropzone | dropzone 6.3.5, MIT. [Upstream](https://github.com/dropzone/dropzone) | Browser script and CSS from the project's pinned package |
| persian-date | persian-date 1.1.0, MIT. [Upstream](https://github.com/babakhani/PersianDate) | Published browser distribution |
| persian-datepicker | persian-datepicker 1.2.0, MIT. [Upstream source](https://github.com/babakhani/pwt.datepicker/tree/v1.2.0) | The published script is enclosed in a function receiving `window.jQuery` as its local dollar binding. This preserves WordPress no-conflict mode |
| select2 | Select2 4.1.0-rc.0, MIT. [Upstream](https://github.com/select2/select2/tree/4.1.0-rc.0) | Existing local distribution |
| swapy | Swapy 1.0.5, GPL-3.0. [Corresponding source](https://github.com/TahaSh/swapy/tree/v1.0.5) | In the published browser bundle, Component slot selectors are scoped to `:scope > [data-swapy-slot]` and item selectors to `:scope > [data-swapy-slot] > [data-swapy-item]`. This makes nested Repeater sorters independent. |

The Select geographic lists derive from Debian iso-codes. Their attribution and license are in [Components/Select/data](../../Components/Select/data/COPYRIGHT). The draft Component skin is drawn from the project's existing Sheyda Panel HTML design.
