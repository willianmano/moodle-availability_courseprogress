[![Moodle Plugin CI](https://github.com/forks-by-kelsoncm/moodle-availability_courseprogress/actions/workflows/ci.yml/badge.svg)](https://github.com/forks-by-kelsoncm/moodle-availability_courseprogress/actions/workflows/ci.yml)

# Moodle availability courseprogress repository

This plugin allows teachers to add activities with restriction based on the student course completion progress. For instance, allow access to a certificate activity only when the student completes at least 70% of the course activities.
 
### How the progress is computed

The condition uses Moodle's own course progress (`\core_completion\progress::get_course_progress_percentage()`, rounded
down): the activities with completion tracking that the user can see on the course page, completed or completed with a
pass grade. A user who has completed the course counts as 100%. If completion is disabled in the course, the condition
is never met, and neither is its negation.

Inside a "must not" group the condition is met while the progress is below the value.

### Requirements

Moodle 4.5 LTS to 5.3 LTS.

### Installation

**First way**

- Clone this repository into the folder availability/condition with the name **courseprogress**
- Access the notification area in moodle and install

**Second way**

- Download this repository
- Extract the content
- Put the folder into the folder folder availability/condition with the name **courseprogress**
- Access the notification area in moodle and install

### Developed and maintained by

Willian Mano
 - Zend Certified PHP Engineer - ZEND028770
 - Certified Scrum Master - 000570341
 - iMasters Certified Professional - PHP - Good Practices - 1076

Moodle profile: https://moodle.org/user/profile.php?id=968235

Linkedin: https://www.linkedin.com/in/willianmano