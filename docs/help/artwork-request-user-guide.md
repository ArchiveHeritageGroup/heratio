---
category: User Guide
title: Artwork requests - placing works in offices and shared spaces
---

# Artwork requests

Staff ask to hang a work in an office, a boardroom or a corridor; the people
responsible for the collection decide; the system records what was asked and what
was agreed. Often called "Art Across Campus".

This is deliberately **not** a loan. A loan goes to another institution and drags
couriers, customs, facility reports and fees behind it. A colleague hanging a
painting on their office wall is none of those things, and filling in a required
partner-institution field with something untrue on every internal booking is how a
collection database stops being evidence of anything. If a placement later becomes
a genuine institutional loan, approval hands it over to the loans module - by a
button, never automatically.

## The screens

| Screen | Who | What it is for |
|---|---|---|
| `/artwork-request` | any signed-in user | My requests and where each one stands |
| `/artwork-request/new` | any signed-in user | Ask for one or more works |
| `/artwork-request/{id}` | the requester, reviewers, approvers, administrators | One request: its works, the decision, the log |
| `/artwork-request/review` | editor, administrator | The review queue, with a decision per work |
| `/artwork-request/placements` | editor, administrator | What is currently out, filterable by overdue |
| `/artwork-request/approvers` | administrator | Who gets notified and who may decide |

## Making a request

Open the **AHG Plugins** menu (the cubes icon at the top) and choose **New artwork request**; **My artwork requests** in the same menu lists the requests you have made. In **Find a work**, type part of a title
or an identifier and pick the work from the list that appears; it is added to the
request. Add as many works as you need and use **Remove** to take one off again.
If the search is not available to you, open **Add by record number instead** and
type the record numbers.

You can also start from a work you are already looking at: on the artwork's
page, click **Request this artwork** (staff who can edit the artwork find it under
**More**). The form opens with that work already on it. A link to
`/artwork-request/new?object_id=<record number>` does the same (several numbers
can be given, separated by commas).

Say where the work is going - building, floor and room - and for how long, and
choose a **purpose**. The purposes come from the Dropdown Manager (list
"Artwork request purpose"), so an administrator can add, rename or retire them
without a code change. Add anything the reviewer needs to weigh, such as an
event date or who will be in the room.

A request covers **several works at once**, but each work is decided
**individually**. Two of the four you asked for can be approved while a third is
declined because it is already promised to an exhibition, and the request as a
whole stays open until each work has an answer.

## Availability: a warning, not a barrier

When you add a work, the system checks whether it is already committed - to
another placement, to a loan, or to an exhibition in the same period - and **warns
you rather than stopping you**.

Warnings about another colleague's request do not say who asked: you see
"Already asked for by someone else for these dates". Reviewers, approvers and
administrators see the name and request number, so they can sort it out. A work
taken off an exhibition no longer counts as committed to it.

That is deliberate. Availability data is only ever as good as the last person to
update it, and a system confident enough to refuse a request on stale data blocks
real work and teaches people to route around it. The warning puts the conflict in
front of the reviewer, who knows what the records do not.

## Deciding

Reviewers work from **Artwork requests → Review**. Each work gets its own
decision - approve, decline, or approve with conditions - and a note explaining
why. The note matters more than the verdict: in a year's time "declined, light
levels in that corridor" is useful and "declined" is not.

A decision reached in a corridor or over coffee can be **recorded as having been
made offline**. The system does not pretend it ran a process it did not; it
records that a decision happened elsewhere and who made it.

The queue shows each request's purpose by its name from the Dropdown Manager.
If a request has been removed while you had the queue open, recording a
decision for it says so instead of reporting success.

## Tracking what is out

**Artwork requests → Placements** lists everything currently placed, with an
**overdue** filter. A placement is overdue when its agreed end date has passed and
the work has not been booked back in.

### Handing a work over and getting it back

A placement has a start and an end, and both are recorded per work:

- **Mark handed over** - press this when the work leaves the store for its office
  or room. The date is recorded and the placements list shows it as handed over.
- **Mark returned** - press this when the work is back with the gallery. The date
  is recorded and the placement ends.

Both buttons are on the placements list and on the request page, next to each
work. They need editor or administrator rights.

Once a work is marked returned it leaves the placements list, no more due-soon or
overdue reminders go out for it, and it is free to be asked for again. When every
work on a request is back, the request's status becomes **returned**.

If the request was handed over to a loan, you can also finish it on the loan:
when the loan is set to **returned** or **closed**, or the loan marks that work as
returned, the placement ends by itself the next time anyone opens the placements
list, the request, or the reminders run. Marking a work returned on the placement
also marks that work returned on its loan, so the loan stops blocking it.

Reminders go out automatically: a **due-soon** notice before the end date and an
**overdue** notice after it. These are scheduled, so they need the scheduler
running on the instance - see the cron and scheduling guide if reminders are not
arriving.

## Who is notified

Administrators set the approver list under **Artwork requests → Approvers**. Those
people receive new requests and may decide them. Keep it current: an approver list
pointing at someone who has left is the usual reason requests sit unanswered.

## Handing over to a loan

If a placement turns out to be an institutional loan - going off-site, to another
organisation, needing a courier or a facility report - an approver can hand it over
to the **loans module** from the request. This creates the loan record with the
work and dates carried across, and it is always an explicit action. Nothing is
converted behind your back.

## Deleting or withdrawing a request

Open the request and press **Delete request**. You are asked to confirm, because
the request, its list of works and its history are removed for good. The deletion
itself is written to the audit trail, with the request number and dates.

- **You can withdraw your own request** while it is still waiting for a decision.
  Once it has been approved or declined, ask an administrator.
- **Administrators** can delete any request.
- A request that has become a **loan record** is kept: close or delete the loan
  instead. A request with works still **handed over** is also kept until they are
  marked returned.

When the button is missing, one of these rules applies; trying anyway shows the reason.

## Permissions

- **Any signed-in user** may make a request and see their own. A request belongs
  to the person who made it: other users who open its address are told it does
  not exist, so names, email addresses and office locations stay private.
- **Approvers** on the approver list can open any request.
- **Editors and administrators** review, decide, see placements, and mark works
  handed over and returned.
- **Administrators** additionally manage the approver list and can delete any
  request (see above).

## When something is not working

**My request has had no response.** Check `/artwork-request/approvers` - if it is
empty or lists someone who has left, nobody is being notified.

**No reminder emails.** Reminders are a scheduled task. Confirm the scheduler is
running on this instance and that mail is configured; the mail settings are held in
the application, not only in the environment file.

**A work I know is free shows a conflict.** The check looks at placements, loans
and exhibitions. Loans that are returned, closed, rejected or cancelled never
count, and neither do placements marked returned. An exhibition booking that was
never closed off is the usual culprit, or a placement nobody marked returned - mark
it returned on the placements list. The warning never blocks you - read it, and
proceed if you know better.

**A work is back but still on the placements list.** Nobody has recorded the
return yet. Press **Mark returned** next to it, or set its loan to returned.

## Related

- Loans - institutional lending, couriers, facility reports, fees
- Exhibitions and the exhibition digital twin - planning what hangs where
- Cron and scheduled tasks - what drives the reminders
