# Changelog

All notable changes to **PTE-PHP** will be documented in this file.

## [1.0.0] - 2026-08-01

### Added
- Initial release of **PTE-PHP** (Piped Template Engine for PHP 8.3+).
- Core Lexer, Parser, ExpressionParser, CodeGenerator, Compiler, TemplateCache, RenderContext, and Escaper.
- Support for AST nodes, control flow (`if`, `else`, `each`, `for`, `switch`, `break`, `continue`, `separator`).
- Template inheritance (`layout`, `section`, `yield`), includes, components with slots, and macros.
- Abstractions for HTMX, Alpine.js, PWA meta tags, minification, and error recovery (`attempt`/`recover`).
- Framework bridges for Laravel, Symfony, CodeIgniter 4, and Yii 2.
- CLI binary `bin/pte`.
- Comprehensive test suite (Unit, Integration, Security, Parity, Bridges).
- Standalone runnable examples for Vanilla PHP, Laravel, Symfony, CodeIgniter 4, and Yii 2.
- Performance benchmark script.
