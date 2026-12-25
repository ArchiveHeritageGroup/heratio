> Heratio Help Center article. Category: Compliance.

# Audit Trail

> **Who can open these pages:** the audit trail pages under /admin/audit are for administrators and editors only.

## User Guide

Track changes made to records: who made them, when, from where, and what changed.

## What Gets Tracked

Each entry records the user, the action, the date and time, the record affected and the IP address. While the audit log is on, records that are created, updated or deleted are logged. Administrators choose what else is logged (see Audit Settings below):

- record views
- searches
- file downloads
- API requests
- sign-ins and failed sign-ins
- access to classified records

## How to Access

- Go to **Reports** (`/reports`) and choose **Audit Log** under **Security & Compliance**, or open `/admin/audit` directly.
- From a record: see Change History below.

## Browsing the Audit Trail

The audit trail lists the latest entries first, with the date and time, user, action, record (entity type and title) and IP address. Click **View Details** on an entry to see everything recorded about it.

### Filters

Under **Filter Audit Logs** you can narrow the list by:

- **Username**
- **Action Type** (the list shows the actions present in the log)
- **Entity Type**
- **From Date** and **To Date**

Click **Apply Filters**, or **Clear** to start again.

## Viewing Change Details

The details page shows the entry in full: the record, the action, the user, the time, the IP address, the request and the changed fields with their old and new values. **Compare Changes** on the list shows the values before and after the change side by side.

### Change history

On the details page, **Change history** next to the entity ID lists every audit entry for that same record. Administrators can also open it from the record itself: **Change history** in the right-hand column of an archival, museum, gallery or DAM record. It includes the changes made in the museum, gallery, library and DAM editors.

People who may edit a record can open **Modification history** under **More** on the record. It lists who saved that record and when, whichever editor was used. Other signed-in users cannot open it. The link shows while the audit log is switched on.

### Other views

The **Quick Links** on the audit trail page open:

- **Statistics Dashboard** (`/admin/audit/statistics`) - totals of created, updated and deleted records, the most active users and recent failed actions, for a chosen time period.
- **User Activity** (`/admin/audit/user-activity`) - what each user did, with filters for user, action and dates.
- **Security Access Log** (`/admin/audit/security-access`) - decisions on access requests, and activity on classified records.
- **Authentication Log** (`/admin/audit/authentication`) - sign-ins and failed sign-ins.

## Exporting Audit Logs

1. Set the filters you want on the audit trail page.
2. Click **Export CSV** (for spreadsheets) or **Export JSON** (for other systems).
3. The file downloads to your computer.

An export holds at most 10,000 entries. For a longer period, export it in parts by date.

## Audit Settings (administrators)

**Settings** in the Quick Links (`/admin/audit/settings`) controls what is logged:

| Setting | What it does |
|---------|--------------|
| **Enable Audit Logging** | Switches the audit log on or off |
| **Log View Actions** | Records each time a record is viewed |
| **Log Search Queries** | Records searches |
| **Log File Downloads** | Records downloads of files |
| **Log API Requests** | Records calls to the API |
| **Log Authentication Events** | Records sign-ins and failed sign-ins |
| **Log Classified Access** | Records access to records with a security classification |
| **Anonymize IP Addresses** | Replaces the last number of each IP address with 0 before it is stored, for privacy laws such as POPIA or GDPR. On by default |
| **Mask Sensitive Data** | Replaces passwords, secrets, tokens and keys with `***` in every audit entry, including the before and after values of a changed record. The entry still shows which field changed. On by default |

How long entries are kept is set on the **Compliance** page in AHG Settings. A pruner removes older entries every day at 03:30, and **Run prune now** runs it at once. A retention of 0 days keeps everything.

## Common Uses

- Find who changed a record, and what they changed
- See what was changed on a given day
- Review one user's activity
- Answer an audit or inspection with an export
- Watch sign-ins and access to classified records

## Tips

- Use the filters before exporting, so the file holds only what you need.
- Check the Statistics Dashboard regularly for failed actions.
- Keep the retention period in line with your organisation's records policy before entries are pruned.

## Need Help?

Contact your system administrator if you experience issues.
