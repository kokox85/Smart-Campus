<?php

namespace App\Tests\Form;

use App\Form\ConfigurationSeuilsType;
use App\Entity\SeuilsSalle;
use Symfony\Component\Form\Test\TypeTestCase;

class ConfigurationSeuilsTypeTest extends TypeTestCase
{
    public function testFormHasAllRequiredFields(): void
    {
        $form = $this->factory->create(ConfigurationSeuilsType::class);
        
        $this->assertTrue($form->has('temperature_min'));
        $this->assertTrue($form->has('temperature_max'));
        $this->assertTrue($form->has('humidite_min'));
        $this->assertTrue($form->has('humidite_max'));
        $this->assertTrue($form->has('co2_min'));
        $this->assertTrue($form->has('co2_max'));
    }

    public function testFormDataClassIsSeuilsSalle(): void
    {
        $form = $this->factory->create(ConfigurationSeuilsType::class);
        $dataClass = $form->getConfig()->getDataClass();
        
        $this->assertEquals(SeuilsSalle::class, $dataClass);
    }

    public function testBuildFormCreatesFields(): void
    {
        $form = $this->factory->create(ConfigurationSeuilsType::class);
        
        $this->assertCount(6, $form);
    }
}
