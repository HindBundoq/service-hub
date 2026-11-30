<?php

namespace Tests\Unit;

use Database\Seeders\JordanianTechnicianNames;
use PHPUnit\Framework\TestCase;

class JordanianTechnicianNamesTest extends TestCase
{
    public function test_demo_technician_names_are_arabic_and_balanced_for_sixty_profiles(): void
    {
        $names = JordanianTechnicianNames::all();

        $this->assertCount(60, $names);
        $this->assertSame(30, collect($names)->where('gender', 'male')->count());
        $this->assertSame(30, collect($names)->where('gender', 'female')->count());

        foreach ($names as $name) {
            $this->assertDoesNotMatchRegularExpression('/[A-Za-z]/', $name['first_name'].$name['last_name']);
        }
    }
}
