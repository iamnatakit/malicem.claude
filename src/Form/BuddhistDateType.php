<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Day, month and year dropdowns that show Buddhist years.
 *
 * Only the year labels are Buddhist: the "years" option and the submitted and stored values stay Gregorian.
 */
final class BuddhistDateType extends AbstractType
{
    private const YEAR_OFFSET = 543;

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        foreach ($view['year']->vars['choices'] as $choice) {
            $choice->label = (string) ((int) $choice->value + self::YEAR_OFFSET);
        }

        $view->vars['label_attr']['id'] = $view->vars['id'].'_label';
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'widget' => 'choice',
            'input' => 'datetime_immutable',
            'format' => 'd MMMM y',
            'placeholder' => ['day' => 'วัน', 'month' => 'เดือน', 'year' => 'ปี พ.ศ.'],
        ]);
    }

    public function getParent(): string
    {
        return DateType::class;
    }
}
