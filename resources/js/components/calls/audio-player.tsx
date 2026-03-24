import { stream } from '@/routes/recordings';

interface Props {
    filename: string;
}

export function AudioPlayer({ filename }: Props) {
    return (
        <div className="px-4 py-2 bg-muted/50">
            <audio
                controls
                src={stream.url(filename)}
                className="h-8 w-full"
                autoPlay
            >
                Your browser does not support the audio element.
            </audio>
        </div>
    );
}
