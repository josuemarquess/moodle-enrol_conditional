
# Moodle 5.1.3+ Compatibility Adaptation

## Project history

- Original development: Kelson Medeiros.
- Corrections and enhancements: Anderson Blaine.
- Compatibility adaptations: Josué Marques.

## Purpose

This fork targets compatibility with Moodle 5.1.3
and subsequent releases within the Moodle 5.1 series.

The adaptation aims to preserve the original
functionality and all previous enhancements.

## Technical changes

- Minimum Moodle version: 2025100603.
- Supported Moodle series: 5.1.
- Updated plugin version metadata.
- Adapted password generation and validation API calls
  for Moodle 5.1.
- Aligned the local_enrolconditions plugin dependency.
- Adjusted automated testing configuration.
- Updated technical documentation.

## Functional scope

No new enrolment conditions or business rules
are intended to be introduced by this adaptation.

All existing features, security mechanisms,
translations and previous enhancements are
intended to be preserved.

## Dependencies

This plugin requires the corresponding Moodle 5.1
adaptation of local_enrolconditions.

https://github.com/josuemarquess/moodle-local_enrolconditions/tree/moodle-5.1

## Validation status

- Release maturity: Release Candidate.
- Target environment: Moodle 5.1.3+.
- Functional validation: Pending.
- Production deployment: Not recommended until validated.

## Upstream repositories

- Original project:
  https://github.com/moodle-by-kelsoncm/moodle-enrol_conditional

- Enhanced fork:
  https://github.com/uaiblaine/moodle-enrol_conditional

## License

GNU GPL v3 or later.

All existing copyright notices and authorship
credits are preserved.
