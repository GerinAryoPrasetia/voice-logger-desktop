interface Props {
    className?: string;
}

export default function AppLogoIcon({ className }: Props) {
    return <img src="/images/voice_logger_logo.png" alt="Voice Logger" className={className} />;
}
