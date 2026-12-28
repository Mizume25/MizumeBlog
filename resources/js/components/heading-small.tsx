export default function HeadingSmall({ title, description }: { title: string; description?: string }) {
    return (
        <header>
            <h3 className="mb-0.5 text-title-block font-medium text-mizume-fourthary-foreground">{title}</h3>
            {description && <p className="text-sm text-header-muted">{description}</p>}
        </header>
    );
}
