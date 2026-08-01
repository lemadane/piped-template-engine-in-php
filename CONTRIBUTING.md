# Contributing to PTE-PHP

Thank you for considering contributing to **PTE-PHP**!

## Development Setup

1. Clone the repository:
   ```bash
   git clone https://github.com/lemadane/piped-template-engine-php.git
   cd piped-template-engine-php
   ```

2. Install dependencies:
   ```bash
   composer install
   ```

3. Run the test suite:
   ```bash
   vendor/bin/phpunit
   ```

4. Run benchmarks:
   ```bash
   php benchmarks/benchmark.php
   ```

## Guidelines

- Follow **PSR-12** coding standard.
- Use explicit PHP 8.3+ return types and type hints.
- Add unit or integration tests for any new features or bug fixes.
- Ensure all tests pass before submitting a Pull Request.
