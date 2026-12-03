# Kuet v1.0.3-MOODLE_405

This release targets Moodle 4.3 to 4.5 and is not compatible with Moodle 5.0
or later. See `CHANGELOG.md` for the complete history.

## Highlights

- Graded podium sessions can award the configured maximum session grade to the
  leading participant or team. Other grades are proportional to that score.
  The new option is enabled by default for new sessions; existing sessions keep
  their previous grading method until a teacher changes the setting.
- Anonymous sessions show each student their own identity or their own team
  while continuing to anonymise other participants.
- Group membership errors are displayed before launch and prevent ambiguous
  group sessions from starting. Duplicate participants are removed from reports.
- Fullscreen and portrait layouts have been improved for student sessions.
- Session scheduling APIs and gradebook recalculation have been improved.

## Upgrade

Install the updated plugin and run Moodle's database upgrade. Existing session
grading settings are preserved, and backups created before this release retain
the previous podium grading method when restored. The "First place receives
100%" option can be enabled in the general settings of a graded podium session.

As with any Moodle upgrade, back up the site and database before updating.
