# Changelog

## 1.2.0 - 2027-01-01
- New option *Lab Tutor hints* of a question: with the plugin `local_labtutor` 0.8.0 or later installed and switched on, students can ask for hints on that question, also in a quiz. Off by default. The option is kept in Moodle XML and in backups.

## 1.1.0 - 2026-12-28
- Added a visual starting-model editor and Test Builder (`edit.js`, `edit-lazy.js`, `checks-lazy.js`, `builder.mustache`) in the question editing form supporting all 9 check types with instant local Q16 check testing by the same rules as the server-side verifier.
- The builder follows a model typed into the JSON field and never overwrites a text that is not a valid model.
- Quiz attempts now hide the Lab Report and Class Live buttons and load `filter_controllab` workspace and model modules lazily.
- Added Node unit tests for the check builder (`tests/checks.test.mjs`), enabled CI without repository-variable gating, and updated dependency to `filter_controllab` 1.1.0 (`2026122800`).

## 1.0.2 - 2026-12-24 (stable)
- Fixed: images in hints and in the feedback are shown to the student, and they are moved and deleted with the question.

## 1.0.1 - 2026-12-24 (stable)
- ControlLab questions exported to Moodle XML can be imported again (the combined feedback broke the import).
- Hints are saved, and the edit form shows the saved feedback and hints again.

## 1.0.0 - 2026-12-10 (stable)
- First stable release (`MATURITY_STABLE`) for Moodle 4.5 to 5.3: server-side Q16 simulation engine bit-identical to
  JavaScript, supporting 9 weighted check types (`topology`, `classify`, `step_response`, `stable`, `tune`,
  `characteristic`, `fault_id`, `servo_target`, `wiring`) with partial credit and per-check review feedback.
- Updated `description.html` and dependency to `filter_controllab` 1.0.0 (`2026121003`).

## 0.8.0 - 2026-12-10 (alpha, phase G)
- Server-side validation of optional `model.report.conclusion` in `program.php` (parity with JavaScript across 76 model cases).

## 0.7.0 - 2026-12-10 (alpha, phase F)
- Server-side validation of `meta.scene` and `model.wiring` in `program.php`.
- New grading check `wiring` in `verifier.php` verifying 4-20 mA and 0-10 V measuring-chain polarity, range and continuity.

## 0.6.0 - 2026-12-10 (alpha, phase E)
- Server-side `fuzzy` block validation and Q16 evaluation (3x3 / 5x5 triangular memberships + weighted-average
  defuzzification) and `meta.digital` zero-order hold sampling + uniform A/D quantization in `simulator.php`, bit-identical
  to JavaScript across all 9 golden simulation cases.

## 0.5.0 - 2026-12-09 (alpha, phase D)
- Server-side `dc_speed` and `dc_position` plants (with `load`, `kv`, `uMax`), bit-identical to JavaScript across all
  golden simulation cases.
- New grading check `servo_target` (output within `[target - window, target + window]` for `t >= atMs`, with optional
  `maxOvershootPct`, `maxOscillation`, and `lockedIntact`).

## 0.4.0 - 2026-12-09 (alpha, phase C)
- Server-side Q16 transducer engine (`classes/local/sensors.php`), bit-identical to JavaScript across all golden sensor
  cases (`tests/fixtures/sensor-cases.json`), wired into `simulator.php` and `program.php`.
- New grading checks: `characteristic` (recorded points within Q16 tolerance, range span, sensitivity, hysteresis, catalog
  transducer choice) and `fault_id` (fault diagnosis and optional faulty-sensor replacement).

## 0.3.0 - 2026-12-09 (alpha, phase B)
- Server-side Q16 simulation engine (`classes/local/simulator.php`), bit-identical to JavaScript across all golden
  simulation cases (`tests/fixtures/sim-cases.json`).
- New grading checks: `step_response` (overshoot, rise time, 2%/5% settling time, steady-state error, IAE, final value and
  control limits), `stable` (bounded response and tail oscillation band), and `tune` (locked blocks + response targets).
- `attempt.js` honours the question's `showmonitor` option for displaying the oscilloscope during attempts.

## 0.2.0 - 2026-12-09 (alpha, phase A)
- Server-side `topology` check (closed loop, negative feedback, connected source, required block types, required links with
  exact IDs or `@type` equivalence, and locked-block integrity) and `classify` check (`loop`, `domain`, `signal`) with
  weighted partial credit.
- Structural topology analysis (`program::analyze_topology`) and model validation parity across 54 golden cases.
- Quiz attempt controller (`attempt.js`) wired to the interactive editor and classification panel; renderer displays a
  per-check pass/fail checklist in review.

## 0.1.0 - 2026-12-09 (alpha)
- Skeleton of the ControlLab question type: the controllab-v1 model with validation on the server (the twin of the JavaScript model), Q16 fixed-point
  arithmetic checked against the same golden cases as the browser, the editing form (starting model, checks, oscilloscope option), backup and restore, privacy provider, English and Serbian strings.
- It does not grade yet: every valid model scores 0 until the simulation engine and the check types arrive.
