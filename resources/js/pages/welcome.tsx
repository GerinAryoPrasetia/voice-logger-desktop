import { Head, Link, usePage } from '@inertiajs/react';
import { dashboard, login, register } from '@/routes';

export default function Welcome({
    canRegister = true,
}: {
    canRegister?: boolean;
}) {
    const { auth } = usePage().props as { auth: { user: unknown } };

    return (
        <>
            <Head title="Voice Logger" />
            <div className="flex min-h-screen flex-col items-center justify-center bg-background p-6">
                <div className="flex w-full max-w-sm flex-col items-center gap-8 text-center">
                    {/* Logo */}
                    <img
                        src="/images/voice_logger_logo.png"
                        alt="Voice Logger"
                        className="size-28 object-contain drop-shadow-lg"
                    />

                    {/* Title & tagline */}
                    <div className="space-y-2">
                        <h1 className="text-3xl font-bold tracking-tight text-foreground">Voice Logger</h1>
                        <p className="text-muted-foreground">
                            Browse, search, and play back call recordings from your SD card.
                        </p>
                    </div>

                    {/* CTA buttons */}
                    <div className="flex w-full flex-col gap-3">
                        {auth.user ? (
                            <Link
                                href={dashboard()}
                                className="inline-flex w-full items-center justify-center rounded-md bg-primary px-6 py-2.5 text-sm font-medium text-primary-foreground shadow-xs transition-colors hover:bg-primary/90"
                            >
                                Go to Dashboard
                            </Link>
                        ) : (
                            <>
                                <Link
                                    href={login()}
                                    className="inline-flex w-full items-center justify-center rounded-md bg-primary px-6 py-2.5 text-sm font-medium text-primary-foreground shadow-xs transition-colors hover:bg-primary/90"
                                >
                                    Log in
                                </Link>
                                {canRegister && (
                                    <Link
                                        href={register()}
                                        className="inline-flex w-full items-center justify-center rounded-md border border-input bg-background px-6 py-2.5 text-sm font-medium text-foreground shadow-xs transition-colors hover:bg-accent"
                                    >
                                        Create an account
                                    </Link>
                                )}
                            </>
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}
