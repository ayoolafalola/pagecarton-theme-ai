<?php

declare(strict_types=1);

namespace PageCarton\PageCarton;

final class DependencyRegistry
{
    private const DEPENDENCIES = ['bootstrap' => ['version' => '5.3','css' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css','js' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js'],'fontawesome' => ['version' => '6','css' => 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css'],'bootstrap-icons' => ['version' => '1','css' => 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css'],'jquery' => ['version' => '3.x','js' => 'https://code.jquery.com/jquery-3.7.1.min.js'],'popper' => ['version' => '2.x','js' => 'https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js'],'owlcarousel' => ['version' => '2.x','css' => 'https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.carousel.min.css','js' => 'https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/owl.carousel.min.js'],'animate' => ['version' => '4.x','css' => 'https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css'],'aos' => ['version' => '2.x','css' => 'https://unpkg.com/aos@2.3.1/dist/aos.css','js' => 'https://unpkg.com/aos@2.3.1/dist/aos.js'],'swiper' => ['version' => '9.x','css' => 'https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.css','js' => 'https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.js'],'isotope' => ['version' => '3.x','js' => 'https://unpkg.com/isotope-layout@3/dist/isotope.pkgd.min.js'],'glightbox' => ['version' => '3.x','css' => 'https://cdn.jsdelivr.net/npm/glightbox@3.3.1/dist/css/glightbox.min.css','js' => 'https://cdn.jsdelivr.net/npm/glightbox@3.3.1/dist/js/glightbox.min.js'],'chartjs' => ['version' => '4.x','js' => 'https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js'],'sweetalert' => ['version' => '2.x','js' => 'https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js'],'moment' => ['version' => '2.x','js' => 'https://cdn.jsdelivr.net/npm/moment@2.30.1/moment.min.js']];

    public function has(string $name): bool
    {
        return isset(self::DEPENDENCIES[$name]);
    }

    public function get(string $name): array
    {
        if (!$this->has($name)) {
            throw new \InvalidArgumentException("Unknown dependency: {$name}");
        }
        return self::DEPENDENCIES[$name];
    }

    public function all(): array
    {
        return self::DEPENDENCIES;
    }
}
