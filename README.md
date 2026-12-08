# Powermail Mail Approval

TYPO3 v12 Extension für die Freigabe von Powermail-Einträgen

## Features

- Backend-Modul zur Verwaltung nicht freigegebener Powermail-Einträge
- Einträge sind nach Erstellungsdatum (crdate) absteigend sortiert
- Einzelne Freigabe oder Ablehnung von Einträgen
- Automatische Filterung im Frontend (Pi2) - nur freigegebene Einträge werden angezeigt

## Installation

1. `composer require taketool/powermail-mailapproval`
2. Datenbank-Update durchführen (neues Feld `approved` wird hinzugefügt)
3. Kein TypoScript-Template nötig, Filter und Template-Override sind automatisch aktiv

## Verwendung

1. Backend-Modul "Mail Approval" im Web-Bereich öffnen
2. Liste der nicht freigegebenen Einträge wird angezeigt
3. Details anzeigen mit "Show Details"
4. Einträge freigeben mit "Approve" oder ablehnen mit "Reject"

## Frontend-Filter

Die Extension ersetzt per DI-Alias (`Configuration/Services.yaml`) das powermail
`MailRepository` durch eine Unterklasse, die in `findListBySettings()` nur
freigegebene Einträge (`approved = 1`) liefert. Das gilt für die Liste (Pi2)
und den Export.

# Configure storagePid via TYPO3 Backend

## Method 1: Direct YAML Editing (Recommended for TYPO3 v11.5)

### Edit config.yaml directly

1. Navigate to `config/sites/your-site/config.yaml`
2. Add the following:

```yaml
settings:
  powermailMailapproval:
    storagePid: 123  # Your storage page UID
```

3. Save the file (no cache clearing needed)

## Method 2: Backend Site Management (TYPO3 v12+)

For TYPO3 v12 and higher, you can edit settings via the backend:

1. Go to **Site Management > Sites**
2. Click on your site
3. Switch to **Settings** tab
4. Add custom setting

However, for **TYPO3 v11.5**, the Settings tab is limited. Use Method 1 instead.

## Method 3: Enable Settings Editing in TYPO3 v11.5

To make settings editable in the backend for TYPO3 v11.5, create a settings definition file:

### Create settings.yaml

Location: `config/sites/your-site/settings.yaml`

```yaml
settings:
  powermailMailapproval:
    storagePid:
      type: int
      label: 'Powermail Storage Page'
      description: 'Select the page where powermail form submissions are stored. Set to 0 to show all entries.'
      default: 0
```

**Note**: Full backend editing support for site settings was introduced in TYPO3 v12. For v11.5, manual YAML editing is the standard approach.

## How the Controller Gets the Page ID

The controller uses multiple fallback methods to get the current page ID:

### 1. From GET Parameters (Primary)
```php
$pageId = (int)($this->request->getQueryParams()['id'] ?? 0);
```

### 2. From POST Parameters (Fallback)
```php
$pageId = (int)($this->request->getParsedBody()['id'] ?? 0);
```

### 3. From Backend User Module Data (Last Resort)
```php
$pageId = (int)($GLOBALS['BE_USER']->getModuleData('web_PowermailMailapprovalApproval/lastPageId') ?? 0);
```

### 4. Use First Available Site (Ultimate Fallback)
```php
$sites = $this->siteFinder->getAllSites();
$site = reset($sites);
```

## Complete Example

### config.yaml
```yaml
rootPageId: 1
base: 'https://example.com/'
languages:
  - languageId: 0
    title: English
    enabled: true
    base: /

# Powermail Mail Approval Settings
settings:
  powermailMailapproval:
    storagePid: 123
```

## Multi-Site Example

### Site 1
```yaml
# config/sites/site1/config.yaml
rootPageId: 1
base: 'https://site1.com/'
settings:
  powermailMailapproval:
    storagePid: 100  # Storage for site 1
```

### Site 2
```yaml
# config/sites/site2/config.yaml
rootPageId: 50
base: 'https://site2.com/'
settings:
  powermailMailapproval:
    storagePid: 200  # Storage for site 2
```

## Verification

After configuration, verify in the backend module:
- Open the Mail Approval module
- The list should only show entries from the configured storage page
- Check the debug output: "Storage PID: 123"

## Technische Details

- Vendor: Taketool
- Extension Key: powermail_mailapproval
- Kompatibel mit: TYPO3 12.4, PHP 8.1+
- Abhängig von: powermail ^12.5

## Lizenz

GPL-2.0-or-later

## Frontend list of approved entries (since 13.0.0)

powermail 13 removed its frontend plugin Pi2. This extension ships a replacement:
content element **"Powermail: approved entries"** (CType `powermailmailapproval_list`), with a list view and a
detail view that show only approved entries. The FlexForm uses Pi2's field names (`settings.flexform.*`).
Search, edit, delete and export from Pi2 are not included. As in Pi2, the detail view is only shown to
logged-in frontend users (it contains every field of the form); the "Details" link is hidden for everyone else,
and their detail requests are redirected to the list page. An element whose list page is another page
(a detail-only element) never renders a list itself: it redirects there, so its field settings (empty = all
fields) cannot expose personal data.

Upgrade from 12.x: the upgrade wizard `powermailPluginUpdater` (powermail's, replaced by this extension) moves
Pi2 content elements (CType `powermail_pi2` or `list`/`powermail_pi2`) and the matching backend group
permissions to the new content element, keeping their FlexForm. It then runs powermail's own migration.
