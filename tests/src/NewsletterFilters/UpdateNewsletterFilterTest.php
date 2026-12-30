<?php

namespace Marktic\Newsletter\Tests\NewsletterFilters;

use Marktic\Newsletter\NewsletterFilters\Actions\UpdateNewsletterFilter;
use Marktic\Newsletter\NewsletterFilters\Exceptions\InvalidFilter;
use Marktic\Newsletter\NewsletterFilters\FilterTypes\FilterTypes;
use Marktic\Newsletter\NewsletterFilters\Models\NewsletterFilter;
use Marktic\Newsletter\NewsletterFilters\Models\NewsletterFilters;
use Marktic\Newsletter\Newsletters\Models\NewsletterNewsletter;
use Marktic\Newsletter\Tests\AbstractTest;
use Mockery;

class UpdateNewsletterFilterTest extends AbstractTest
{
    public function test_the_values_are_normalized_and_saved(): void
    {
        $filter = $this->filter(12);
        $filter->shouldReceive('save')->once();

        $this->action($filter, ['list'])->withValues(['4', '9'])->execute();

        self::assertSame([4, 9], $filter->getValues());
    }

    public function test_filters_of_other_newsletters_are_refused(): void
    {
        $filter = $this->filter(13);
        $filter->shouldNotReceive('save');

        $this->expectException(InvalidFilter::class);
        $this->action($filter, ['list'])->withValues(['4'])->execute();
    }

    public function test_unavailable_types_are_refused(): void
    {
        $filter = $this->filter(12);
        $filter->shouldNotReceive('save');

        $this->expectException(InvalidFilter::class);
        $this->action($filter, ['channel'])->withValues(['4'])->execute();
    }

    protected function action($filter, array $types): UpdateNewsletterFilter
    {
        $repository = Mockery::mock(NewsletterFilters::class);
        $repository->shouldReceive('findOne')->with(5)->andReturn($filter);
        $newsletter = Mockery::mock(NewsletterNewsletter::class)->makePartial();
        $newsletter->setId(12);

        return UpdateNewsletterFilter::for($newsletter, '5')
            ->withFilterTypes(FilterTypes::only($types))
            ->withRepository($repository);
    }

    protected function filter(int $newsletterId)
    {
        $filter = Mockery::mock(NewsletterFilter::class)->makePartial();
        $filter->setIdNewsletter($newsletterId);
        $filter->setType('list');
        $filter->setValues([1]);
        return $filter;
    }
}
