# Powermail Mail Approval – User Guide

This guide is for backend editors who review tournament registrations and other
form submissions before they are published on the website.

## What it does

When someone submits a powermail form on the website, the entry is stored as
**pending**. An editor checks it in the backend and then either **approves** it
or **rejects** it.

Only approved entries appear in the public list on the website (for example
the tournament list). Rejected entries are deleted.

## Where to find it

1. Log in to the TYPO3 backend.
2. In the module menu, open **Web › Mail Approval**.
3. Select a page of the website in the page tree. The module uses that page to
   decide which site's entries to show.

## Reviewing entries

### The list (Ausstehende Freigabe)

The list shows all pending entries, newest first, 20 per page. Columns:

| Column | Meaning |
|--------|---------|
| No. | Running number in the list |
| Name / Vorname | Name of the person who submitted the form |
| E-Mail | Their e-mail address |
| ausrichtender Verein | Hosting club |
| Zeitraum | Tournament date(s) as typed in the form |
| Submitted (Eingereicht) | When the form was sent |
| Actions (Aktionen) | Details, Approve, Reject |

If there are more entries than fit on one page, use the page numbers below the
table.

When everything has been handled, the module shows **"No pending entries"**.

### Looking at an entry (Details)

Click **Details** to see everything the person filled in: form name, sender,
submission time, approval status and every form field with its answer.

The approve and reject buttons appear both at the top and at the bottom of
this view.

### Approving (Freigeben)

Click **Approve**. This happens **immediately, without a confirmation
question**. The entry disappears from the pending list.

When you approve from the details view, you stay on that entry and it shows
"already approved".

### Rejecting (Ablehnen)

Click **Reject** and confirm the question. The entry is removed from the list
and from the website.

Rejected entries are marked as deleted, not erased. An administrator can
restore one with the **Recycler** module if it was rejected by mistake.

## On the website

The public list of entries (the powermail "list" plugin) is sorted
automatically by the start date in the **Zeitraum** field, earliest first.
Entries whose date cannot be read are placed at the end.

Date formats that sort correctly include `14.08.2026`, `14.-16.08.2026`,
`14.08.2026 - 16.08.2026`, `Sonntag, 26.04.2026` and `12. - 14. Juni 2026`.
Ask submitters to use one of these if an entry ends up in the wrong place.

## For administrators: settings

Settings are stored in the site configuration
(`config/sites/<site>/config.yaml`, or **Site Management › Sites › Settings**):

```yaml
settings:
  powermailMailapproval:
    storagePid: 123     # page that stores the form submissions; 0 = all pages
    itemsPerPage: 20    # entries per page in the backend list
```

If `storagePid` is set, editors only see entries from that page, and can only
approve or reject those.

## Technical details

See [01_tournamentSort.md](01_tournamentSort.md#typo3-12--php-81-review-2026-11-01).
