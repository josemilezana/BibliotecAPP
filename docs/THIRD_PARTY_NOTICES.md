# Third-party software and external services

This document covers the initial **BibliotecAPP web v0.2.62** source snapshot. It is an inventory and is **not** a grant of rights over third-party materials.

## Libraries and tooling

- **ZXing Browser** (`@zxing/browser@0.2.1`): loaded at runtime from unpkg, not vendored in this source archive. **MIT License**. Original project: https://github.com/zxing-js/browser . Operators should review the third-party CDN's availability and privacy implications.
- **PHPMailer**: separate optional installation, not bundled. **LGPL-2.1-only** (with upstream notices). Source: https://github.com/PHPMailer/PHPMailer .
- **PHP, JavaScript runtime and MySQL/MariaDB**: provided separately by the operator and subject to their respective licenses.

The software does not include credentials for these services.

## Book metadata, artwork and third-party sites

BibliotecAPP can access external book metadata and cover-image services including Google Books, Open Library and the Biblioteca Nacional de España catalogue. Each operator must review applicable API terms, rate limits, privacy requirements and attribution obligations. Book descriptions, metadata and especially **cover art are not re-licensed** by BibliotecAPP's software license.

External links, including Google, Wikipedia and Goodreads, lead to third-party services. Trademark and domain names remain the property of their respective owners.

## Project branding

The AGPL grants rights in covered software; it does not grant trademark rights in the name **BibliotecAPP** or any third-party marks. Do not imply that an independently hosted installation is officially operated or endorsed by the project maintainer.

## Operators and privacy

No production user data, email addresses, private photos, signing credentials or server secrets are included in this repository. Independent operators are responsible for their own users, hosting configuration, privacy notices and compliance.

## GitHub Mark · Octicons 19.43.0 · MIT

The GitHub icon embedded in `public/index.php` comes from [Octicons](https://github.com/primer/octicons). GitHub and its logo are trademarks of GitHub, Inc.

MIT License

Copyright (c) 2026 GitHub Inc.

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
