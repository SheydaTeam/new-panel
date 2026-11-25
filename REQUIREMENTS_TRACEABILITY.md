# Requirements Traceability

| ID | Requirement/Subsystem | Source | Implementation File/Class | Tests | Status |
|---|---|---|---|---|---|
| TRD-1.1-php | PHP 7.4 minimum; PHP 7.4-8.3 compatibility | TRD 1.1; TDD 1 | All project PHP | PHP syntax/PHP version matrix | Not Started |
| TRD-1.1-wp | WordPress compatibility and plugin metadata | TRD 1.1 | `Init.php` | WP integration matrix | In Progress |
| TRD-1.1-local-assets | Third-party assets local; no CDNs | TRD 1.1; TDD 10.10 | `Panel/Assets/AssetManager.php` | Asset audit/tests | Not Started |
| TRD-1.2-separation | Separation of concerns and OOP | TRD 1.2; TDD 3.1 | Core/Panel/Component subsystems | Architecture review/tests | Not Started |
| TRD-2.1-hierarchy | Client > Panel > Section > Page > Page Part > Components | TRD 2.1; TDD 6.1 | `Core/Application.php`, `Panel/Panel.php`, hierarchy classes | Hierarchy unit/integration tests | Not Started |
| TRD-2.2-auto | Automatic Page behavior | TRD 2.2; TDD 7.1 | `Panel/Page/AutomaticPage.php`, Component Engine, Option storage | Automatic Page tests | Not Started |
| TRD-2.3-custom | Custom Page ownership and callbacks | TRD 2.3; TDD 7.2 | `Panel/Page/CustomPage.php`, submission processor | Custom callback tests | Not Started |
| TRD-2.4-form | One form and per-Page outcomes | TRD 2.4; TDD 7.5 | Renderer, `PanelSubmissionProcessor.php` | Shared form/submission tests | Not Started |
| TRD-2.5-components | Base Component inventory | TRD 2.5; TDD 13 | `Components/*` | Per-Component tests | Not Started |
| TRD-2.6-conditions | Three Condition channels | TRD 2.6; TDD 11 | `Panel/Condition/*` | JS/PHP parity fixtures | Not Started |
| TRD-2.7-storage | Automatic storage, Reset, migrations | TRD 2.7; TDD 8-9 | `Panel/Storage/*`, `Migration/*`, `Update/*` | Storage/reset/migration tests | Not Started |
| TRD-2.8-i18n | RTL/LTR/WPML/Polylang/Multisite | TRD 2.8; TDD 12 | Application, Option storage, Asset storage | Language/multisite matrix | Not Started |
| TRD-2.9-assets | Local assets and Dynamic CSS | TRD 2.9; TDD 10.10, 14 | `Panel/Assets/*`, `Panel/CSS/*` | Asset/CSS tests | Not Started |
| TRD-2.10-search | Panel Search | TRD 2.10; TDD 15 | `Panel/Search/*` | Search/navigation tests | Not Started |
| TRD-2.11-import-export | JSON lifecycle | TRD 2.11; TDD 16 | `Panel/ImportExport/*` | Import/export tests | Not Started |
| TRD-2.12-ajax | Existing AJAXFactory reuse | TRD 2.12; TDD 17 | `AJAX.php`, `Panel/Ajax/*` | AJAX nonce/capability tests | Not Started |
| TRD-2.13-templates | Templates and overrides | TRD 2.13; TDD 20 | `Templates/*` | Template rendering tests | Not Started |
| TRD-2.14-extensibility | Future Form/Meta Box reuse | TRD 2.14; TDD 18-19 | Component Engine public API | Standalone rendering tests | Not Started |
| TRD-5-security | Security and escaping | TRD 5.1 | Submission, storage, renderer, AJAX | Security tests | Not Started |
| TRD-5-a11y | Accessibility | TRD 5.2 | Templates, Component drafts, JS | Keyboard/DOM tests | Not Started |
| TRD-5-performance | Asset and CSS performance | TRD 5.3 | Asset/CSS/Component subsystems | Performance checks | Not Started |
| TRD-5-testing | Compatibility/testing coverage | TRD 5.4 | Repository test/CI setup | Matrix below | Blocked |

| ID | Requirement/Subsystem | Source | Implementation File/Class | Tests | Status |
|---|---|---|---|---|---|
| FLOW-2-entry | Idempotent load, Panel registration, capability, rendering | App-Flow 2 | `Core/Application.php`, `PanelManager.php`, Renderer | Bootstrap/menu tests | Not Started |
| FLOW-3-render-all | Render all Pages once and one outer form | App-Flow 3.1 | Panel Renderer, Template | Single-render/form tests | Not Started |
| FLOW-3-nav | Section/Page navigation fallback | App-Flow 3.2 | Sidebar template and JS Condition engine | Navigation tests | Not Started |
| FLOW-4-auto | Automatic Page render flow | App-Flow 4.1 | Automatic Page renderer | Automatic render tests | Not Started |
| FLOW-4-custom | Custom callback render ownership | App-Flow 4.2 | Custom Page renderer | Custom render tests | Not Started |
| FLOW-5-pagepart | Page Part Toggle and visibility | App-Flow 5 | `Panel/PagePart/*`, templates | Page Part tests | Not Started |
| FLOW-6-js-conditions | JS Visibility/Disabled/Read-only | App-Flow 6.1 | JS Condition evaluator | Condition fixture parity | Not Started |
| FLOW-6-auto-server | PHP Automatic save processing | App-Flow 6.2 | `PhpEvaluator.php`, Component Engine | Protected-value tests | Not Started |
| FLOW-6-custom-evaluator | Optional pure PHP evaluator | App-Flow 6.3 | `Panel/Condition/PhpEvaluator.php` | Pure evaluator tests | Not Started |
| FLOW-7-save | Shared Panel submission lifecycle | App-Flow 7.1 | `PanelSubmissionProcessor.php`, AJAX | Mixed submission tests | Not Started |
| FLOW-7-auto-outcomes | Automatic saved/unchanged/failed results | App-Flow 7.2 | Submission processor/storage | Per-Page result tests | Not Started |
| FLOW-7-custom-outcomes | Custom true/WP_Error/invalid return outcomes | App-Flow 7.3 | Submission processor | Callback contract tests | Not Started |
| FLOW-8-reset-auto | Automatic Reset scopes/defaults/Repeater | App-Flow 8.1 | Reset subsystem/storage | Reset tests | Not Started |
| FLOW-8-reset-custom | Custom reset ownership | App-Flow 8.2 | Custom callback responsibility | Contract tests | Not Started |
| FLOW-9-search | Search and hidden-result behavior | App-Flow 9 | Search subsystem | Search tests | Not Started |
| FLOW-10-import-export | Automatic-only built-in lifecycle | App-Flow 10 | Import/export subsystem | Import/export tests | Not Started |
| FLOW-11-migration | Atomic Automatic migration lifecycle | App-Flow 11 | Migration/Update subsystems | Migration tests | Not Started |
| FLOW-12-errors | Duplicate and per-Page error reporting | App-Flow 12 | Panel Manager/renderer/submission | Error reporting tests | Not Started |

| ID | Requirement/Subsystem | Source | Implementation File/Class | Tests | Status |
|---|---|---|---|---|---|
| TDD-3-app | Application and initialization | TDD 3.1-3.3 | `Core/Application.php`, `Init.php` | Bootstrap idempotency | Tested |
| TDD-4-manager | Panel Manager and duplicate names | TDD 4.2 | `Panel/PanelManager.php` | Duplicate registration tests | Tested |
| TDD-4-registry-global | Global Component Registry | TDD 4.3 | `Components/ComponentRegistry.php` | Registry tests | Tested |
| TDD-4-registry-panel | Panel-local registry inheritance/precedence | TDD 4.3-4.4 | `Panel/ComponentManager.php` | Scope/precedence tests | Tested |
| TDD-5-panel | Panel configuration and hooks | TDD 5 | `Panel/Panel.php`, `Core/Hooks.php` | Panel config/hook tests | Tested |
| TDD-6-pagepart | Page hierarchy and Page Part contract | TDD 6 | `Panel/Section.php`, `Panel/Page.php`, `Panel/PagePart.php` | Hierarchy tests | Tested |
| TDD-6-ids | ID uniqueness/path token validation | TDD 6.5 | `Core/Utils.php`, hierarchy classes | ID tests | Tested |
| TDD-7-auto | Automatic Page rendering | TDD 7.1 | `Panel/Renderer/PanelRenderer.php` | Automatic tests | In Progress |
| TDD-7-custom | Custom Page callback/data ownership | TDD 7.2 | Custom Page callbacks/Submission Processor | Custom tests | Tested |
| TDD-7-shared-form | Shared form and mixed Page submission | TDD 7.5 | `PanelRenderer.php`, `PanelSubmissionProcessor.php` | Shared form tests | Tested |
| TDD-8-option | Concrete language-specific WordPress Option storage | TDD 8 | `Panel/Storage/AutomaticOptionStorage.php` | Option tests | Tested |
| TDD-8-value-resolution | Saved > explicit value > default > empty/null | TDD 8.3 | Component Engine | Value resolution fixtures | Not Started |
| TDD-8-reset | Reset scope and Repeater default behavior | TDD 8.4 | Reset subsystem/storage | Reset tests | Not Started |
| TDD-9-migration | Migration lifecycle and atomic writes | TDD 9 | `Panel/Migration/MigrationManager.php`, `Panel/Update/UpdateManager.php` | Migration tests | Tested |
| TDD-10-interface | ComponentInterface/AbstractComponent | TDD 10.2 | `Components/ComponentInterface.php`, `AbstractComponent.php` | Contract tests | Tested |
| TDD-10-render-context | Component lifecycle/render context | TDD 10.1, 10.3 | Component Engine/Renderer | Render context tests | Not Started |
| TDD-10-names | DOM ID/name/path distinction | TDD 10.5 | Component Engine/Renderer | Name/DOM ID tests | Not Started |
| TDD-10-common-attrs | Common Component attributes/i18n | TDD 10.6-10.7 | AbstractComponent/Engine | Attribute/i18n tests | Not Started |
| TDD-10-sanitize-validation | Separate sanitize/validate pipeline | TDD 10.8 | Sanitization/Validation/Engine | Security validation tests | Not Started |
| TDD-10-errors | Component field error mapping | TDD 10.9 | Engine/result presenter | Error path tests | Not Started |
| TDD-10-assets | Asset declarations/dedup/version/conflicts | TDD 10.10 | `Panel/Assets/AssetManager.php` | Asset unit tests | In Progress |
| TDD-10-lazy | Heavy Component lazy initialization | TDD 10.11 | Asset/JS Component lifecycle | Browser tests | Not Started |
| TDD-10-nested | Nested Component support | TDD 10.12 | Component Engine | Nested render tests | Not Started |
| TDD-10-repeater | UUIDv4, sorting, and storage | TDD 10.13, 10.15 | Repeater Component/JS | Repeater tests | Not Started |
| TDD-10-paths | Absolute/relative/wildcard paths | TDD 10.14 | `Panel/Condition/PathResolver.php` | Path fixtures | Not Started |
| TDD-11-definition | Normalized Condition format/operators | TDD 11.1-11.4 | PhpEvaluator/JS evaluator | Operator fixtures | Not Started |
| TDD-11-groups | AND/OR nested groups and wildcard quantifiers | TDD 11.3 | PhpEvaluator/JS evaluator | Group fixtures | Not Started |
| TDD-11-paths | Repeater and navigation path resolution | TDD 11.4 | PathResolver | Path fixtures | Not Started |
| TDD-11-deps | Dependency graph/cycle detection | TDD 11.5 | DependencyAnalyzer | Cycle fixtures | Not Started |
| TDD-11-js | JS independent channel evaluator | TDD 11.6 | JS Condition Engine | Browser/parity tests | Not Started |
| TDD-11-pure-evaluator | Pure PHP public evaluator API | TDD 11.7 | `Panel/Condition/PhpEvaluator.php` | PHP unit fixtures | In Progress |
| TDD-11-auto-evaluator | Automatic server state/protection | TDD 11.8, 11.11 | Component Engine/PhpEvaluator | Protected-value tests | Not Started |
| TDD-11-custom-evaluator | Optional Custom PHP evaluator use | TDD 11.9 | Public evaluator API | Custom callback tests | Not Started |
| TDD-11-parity | JS/PHP fixture parity | TDD 11.10 | Both evaluators/fixtures | Parity suite | Not Started |
| TDD-12-i18n | Language Options, i18n, multisite | TDD 12 | `Panel/Localization/LocaleManager.php`, `AutomaticOptionStorage.php` | Language/multisite tests | In Progress |
| TDD-13-button | Button Component | TDD 13.1 | `Components/BuiltInComponents.php` | Component fixture | In Progress |
| TDD-13-switch | Switch/Toggle Component | TDD 13.2 | `Components/Switch/SwitchComponent.php` | Component fixture | Not Started |
| TDD-13-input | Input Component | TDD 13.3 | `Components/Input/InputComponent.php` | Component fixture | Not Started |
| TDD-13-select | Select Component | TDD 13.4 | `Components/Select/SelectComponent.php` | Component fixture | Not Started |
| TDD-13-multi-text | Multi Text Component | TDD 13.5 | `Components/MultiText/MultiTextComponent.php` | Component fixture | Not Started |
| TDD-13-color | Color Picker Component | TDD 13.6 | `Components/ColorPicker/ColorPickerComponent.php` | Component fixture | Not Started |
| TDD-13-checkbox-radio | Checkbox and Radio Components | TDD 13.7 | `Components/Checkbox/*`, `Components/Radio/*` | Component fixtures | Not Started |
| TDD-13-textarea | Textarea Component | TDD 13.8 | `Components/Textarea/TextareaComponent.php` | Component fixture | Not Started |
| TDD-13-button-set | Button Set Component | TDD 13.9 | `Components/ButtonSet/ButtonSetComponent.php` | Component fixture | Not Started |
| TDD-13-datetime | DateTime Picker Component | TDD 13.10 | `Components/DateTimePicker/*` | Component fixture | Not Started |
| TDD-13-date-range | Date Range Component | TDD 13.11 | `Components/DateRange/*` | Component fixture | Not Started |
| TDD-13-notice | Notice/Info Bar Component | TDD 13.12 | `Components/Notice/NoticeComponent.php` | Component fixture | Not Started |
| TDD-13-slider | Slider Component | TDD 13.13 | `Components/Slider/SliderComponent.php` | Component fixture | Not Started |
| TDD-13-spinner | Spinner Component | TDD 13.14 | `Components/Spinner/SpinnerComponent.php` | Component fixture | Not Started |
| TDD-13-image | Image Component | TDD 13.15 | `Components/Image/ImageComponent.php` | Component fixture | Not Started |
| TDD-13-image-select | Image Select Component | TDD 13.16 | `Components/ImageSelect/*` | Component fixture | Not Started |
| TDD-13-file | File Selector Component | TDD 13.17 | `Components/FileSelector/*` | Component fixture/security | Not Started |
| TDD-13-repeater | Repeater Component | TDD 13.18 | `Components/Repeater/*` | Repeater suite | Not Started |
| TDD-13-tab | Tab Component | TDD 13.19 | `Components/Tab/*` | Component fixture | Not Started |
| TDD-13-ace | Ace Editor Component | TDD 13.20 | `Components/AceEditor/*` | Component fixture | Not Started |
| TDD-13-icon | Icon Picker Component | TDD 13.21 | `Components/IconPicker/*` | Component/front-end asset fixture | Not Started |
| TDD-13-divider | Divider Component | TDD 13.22 | `Components/Divider/*` | Component fixture | Not Started |
| TDD-13-editor | Text Editor Component | TDD 13.23 | `Components/TextEditor/*` | Dynamic Repeater/editor tests | Not Started |
| TDD-13-future | Future extensible Component types | TDD 13.24 | Global/Panel registry | Extension tests | Not Started |
| TDD-14-css | CSS Compiler/Dynamic CSS | TDD 14 | `Panel/CSS/CssCompiler.php`, `CssAssetStorage.php` | CSS fixtures | Tested |
| TDD-15-search | Search indexing/navigation | TDD 15 | `Panel/Search/*` | Search fixtures | Not Started |
| TDD-16-import-export | JSON Import/Export/URL conversion | TDD 16 | `Panel/ImportExport/PanelImportExport.php` | Import/export fixtures | Tested |
| TDD-17-ajax | AJAXFactory and shared save action | TDD 17 | `AJAX.php`, `Panel/Ajax/*` | AJAX tests | Not Started |
| TDD-18-standalone | Standalone Component rendering | TDD 18 | `Core/Application.php`, `Components/ComponentEngine.php` | Standalone rendering tests | Tested |
| TDD-19-form | Future Form Engine reuse | TDD 19 | `Form/Form.php`, Component Engine contracts | Architecture tests | Tested |
| TDD-20-template | Panel/Page/Part/templates | TDD 20 | `Templates/*` | Template tests | Not Started |
| TDD-24-docs | API docs and executable examples | TDD 24 | Documentation/examples | Example smoke tests | Not Started |
| PLAN-1 | Phase 1 Core Architecture | Implementation-Plan 3.1, 6 | Core/registry/component contract | Phase 1 matrix | Tested |
| PLAN-2 | Phase 2 Component Engine | Implementation-Plan 3.1, 6 | Component subsystems | Phase 2 matrix | Not Started |
| PLAN-3 | Phase 3 Panel Engine | Implementation-Plan 3.1, 6 | Panel/submission/templates | Phase 3 matrix | Not Started |
| PLAN-4 | Phase 4 Additional Features | Implementation-Plan 3.1, 6 | Import/CSS/migration/i18n | Phase 4 matrix | Not Started |
| PLAN-5 | Phase 5 Extensibility | Implementation-Plan 3.1, 6 | Form/Meta Box/docs/debug | Phase 5 matrix | Not Started |
