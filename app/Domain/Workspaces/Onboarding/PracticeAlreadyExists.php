<?php

namespace App\Domain\Workspaces\Onboarding;

use RuntimeException;

/** The account already has a doctor profile (a double submit of the wizard). */
final class PracticeAlreadyExists extends RuntimeException {}
