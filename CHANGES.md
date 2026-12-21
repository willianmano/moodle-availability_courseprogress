# Changes

## 1.1.0 (2026-12-21)

1. Fixed the negation: inside a "must not" group the condition is met while the progress is below the value (it used to
   block only when the progress was exactly the value).
2. The constructor validates the value (an integer from 0 to 100; numeric strings saved by the form are accepted) and
   `save()` stores it as an integer.
3. `get_debug_string()` shows the minimum progress instead of the current date; new `condition::get_json()`.
4. Requires Moodle 4.5 and declares support for 4.5 and 5.3.
5. PHPUnit tests and GitHub Actions CI (`moodle-plugin-ci`), replacing Travis.

## 1.0.0 (2020-07-01)

1. First release, by Willian Mano.
