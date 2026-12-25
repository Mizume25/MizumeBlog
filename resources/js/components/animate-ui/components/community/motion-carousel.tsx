import { TurtleService } from "@/custom/services"
import * as React from 'react';
import { motion, type Transition } from 'motion/react';
import { EmblaOptionsType, EmblaCarouselType } from 'embla-carousel';
import useEmblaCarousel from 'embla-carousel-react';
import { Button } from '@/components/animate-ui/primitives/buttons/button';
import { ChevronRight, ChevronLeft } from 'lucide-react';
import { WorkRecord } from '@/types/definitions';
import { Link } from '@inertiajs/react';
import { cn } from '@/lib/utils';
import { useLangStore } from '@/store/lang-store';

/** Nombres de las flechas para lectores de pantalla */
const ARROWS = {
  es: { prev: 'Obra anterior', next: 'Obra siguiente' },
  en: { prev: 'Previous work', next: 'Next work' },
};


type PropType = {
  slides: WorkRecord[];
  options?: EmblaOptionsType;
  changeWork: (work: WorkRecord) => void
};




type EmblaControls = {
  selectedIndex: number;
  scrollSnaps: number[];
  prevDisabled: boolean;
  nextDisabled: boolean;
  onDotClick: (index: number) => void;
  onPrev: () => void;
  onNext: () => void;
};

type DotButtonProps = {
  selected?: boolean;
  /** Posición en el carrusel (desde 1) */
  position: number;
  /** Título de la obra: solo para lectores de pantalla, a la vista ya está en la ficha */
  title: string;
  onClick: () => void;
};

const transition: Transition = {
  type: 'spring',
  stiffness: 240,
  damping: 24,
  mass: 1,
};

const useEmblaControls = (
  emblaApi: EmblaCarouselType | undefined,
): EmblaControls => {
  const [selectedIndex, setSelectedIndex] = React.useState(0);
  const [scrollSnaps, setScrollSnaps] = React.useState<number[]>([]);
  const [prevDisabled, setPrevDisabled] = React.useState(true);
  const [nextDisabled, setNextDisabled] = React.useState(true);

  const onDotClick = React.useCallback(
    (index: number) => emblaApi?.scrollTo(index),
    [emblaApi],
  );

  const onPrev = React.useCallback(() => emblaApi?.scrollPrev(), [emblaApi]);
  const onNext = React.useCallback(() => emblaApi?.scrollNext(), [emblaApi]);

  const updateSelectionState = (api: EmblaCarouselType) => {
    setSelectedIndex(api.selectedScrollSnap());
    setPrevDisabled(!api.canScrollPrev());
    setNextDisabled(!api.canScrollNext());
  };

  const onInit = React.useCallback((api: EmblaCarouselType) => {
    setScrollSnaps(api.scrollSnapList());
    updateSelectionState(api);
  }, []);

  const onSelect = React.useCallback((api: EmblaCarouselType) => {
    updateSelectionState(api);
  }, []);

  React.useEffect(() => {
    if (!emblaApi) return;

    onInit(emblaApi);
    emblaApi.on('reInit', onInit).on('select', onSelect);

    return () => {
      emblaApi.off('reInit', onInit).off('select', onSelect);
    };
  }, [emblaApi, onInit, onSelect]);

  return {
    selectedIndex,
    scrollSnaps,
    prevDisabled,
    nextDisabled,
    onDotClick,
    onPrev,
    onNext,
  };
};

function MotionCarousel(props: PropType) {
  const { slides, options, changeWork } = props;
  const [emblaRef, emblaApi] = useEmblaCarousel(options);
  const {
    selectedIndex,
    scrollSnaps,
    prevDisabled,
    nextDisabled,
    onDotClick,
    onPrev,
    onNext,
  } = useEmblaControls(emblaApi);

  React.useEffect(() => {
    const work = slides[selectedIndex];
    if (work) changeWork(work);
  }, [selectedIndex, slides, changeWork]);

  const FALLBACK_COVER = TurtleService.onPath('dead');
  const T = ARROWS[useLangStore((l) => l.lang)];

  // --slide-size desde md: al menos el ancho de una portada de esa altura (0,7). Solo con el 30 % quedaba aplastada
  return (
    <div
  className="flex h-full w-full flex-col justify-center gap-3 rounded-2xl bg-mizume-fourthary p-3 md:p-4
  [--slide-height:16rem] sm:[--slide-height:20rem] md:[--slide-height:18rem]
  [--slide-spacing:0.75rem] md:[--slide-spacing:1.5rem]
  [--slide-size:80%] md:[--slide-size:max(30%,calc(var(--slide-height)*0.7))]"
>
      <div className="overflow-hidden" ref={emblaRef}>
        <div className="flex touch-pan-y touch-pinch-zoom">
          {slides.map((p, i) => {
            const isActive = i === selectedIndex;
            // cover_url siempre viene en el JSON (accessor de Work); no depende de cargar `media`
            const cover = p.cover_url ?? FALLBACK_COVER;

            return (
              <div
                key={i}
                className="mr-[var(--slide-spacing)] flex h-[var(--slide-height)] min-w-0 flex-none basis-[var(--slide-size)]"
              >
                <motion.div
                  className="size-full"
                  initial={false}
                  animate={{ scale: isActive ? 1 : 0.9 }}
                  transition={transition}
                >
                  {/* Enlace a la obra: con teclado, Tab llega a cada portada y Enter la abre. El nombre es el alt de la imagen */}
                  <Link
                    href={route("works.show", p.slug)}
                    className="group flex size-full items-center justify-center overflow-hidden rounded-xl border-4 border-mizume-secondary bg-mizume-primary p-2 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-input-focus"
                  >
                    <img
                      data-cover={p.slug}
                      src={cover}
                      alt={p.title}
                      loading={i === 0 ? 'eager' : 'lazy'}
                      draggable={false}
                      className="max-h-full max-w-full select-none rounded-2xl object-cover transition-transform duration-300 ease-in-out group-hover:scale-120 group-focus-visible:scale-110"
                    />
                  </Link>
                </motion.div>
              </div>
            );
          })}
        </div>
      </div>

      <div className="flex items-center justify-center gap-2 md:justify-between">
        <Button
          className="size-10 rounded-2xl hover:bg-mizume-secondary max-md:hidden"
          onClick={onPrev}
          disabled={prevDisabled}
          aria-label={T.prev}
        >
          <ChevronLeft className="size-9 text-mizume-fourthary-foreground cursor-pointer" aria-hidden="true" />
        </Button>

        <div className="flex min-w-0 flex-wrap items-center justify-center gap-2 rounded-2xl bg-mizume-secondary px-3 py-1 text-mizume-secondary-foreground">
          {scrollSnaps.map((_, index) => (
            <DotButton
              key={index}
              position={index + 1}
              title={slides[index]?.title ?? ''}
              selected={index === selectedIndex}
              onClick={() => onDotClick(index)}
            />
          ))}
        </div>

        <Button
          className="size-10 rounded-2xl hover:bg-mizume-secondary max-md:hidden"
          onClick={onNext}
          disabled={nextDisabled}
          aria-label={T.next}
        >
          <ChevronRight className="size-9 text-mizume-fourthary-foreground cursor-pointer" aria-hidden="true" />
        </Button>
      </div>
    </div>
  );
}

/**
 * Punto de una obra: el activo crece y muestra su número.
 * La zona pulsable es el botón, de 24 px como mínimo (WCAG 2.2, 2.5.8); el punto que se ve sigue midiendo 12.
 */
function DotButton({ selected = false, position, title, onClick }: DotButtonProps) {
  return (
    <button
      type="button"
      onClick={onClick}
      aria-label={`${position}. ${title}`}
      aria-current={selected}
      className="group flex min-h-6 min-w-6 shrink-0 cursor-pointer select-none items-center justify-center rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
    >
      <motion.span
        initial={false}
        aria-hidden="true"
        className={cn(
          'flex items-center justify-center rounded-full text-sm font-bold leading-none tabular-nums transition-colors',
          selected ? 'bg-mizume-primary text-mizume-primary-foreground' : 'bg-current/40 group-hover:bg-current/70',
        )}
        animate={{
          width: selected ? 28 : 12,
          height: selected ? 28 : 12,
        }}
        transition={transition}
      >
        {selected && position}
      </motion.span>
    </button>
  );
}

export { MotionCarousel };
