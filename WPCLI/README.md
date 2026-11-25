# WP-CLI Integration Boundary

The specifications do not define a concrete WP-CLI command surface. This directory intentionally contains no speculative commands.

Future WP-CLI helpers must reuse public `Application`, `PanelManager`, Component Engine, Migration Manager, and Import/Export APIs. They must not read or write Panel Options outside the concrete storage APIs.
