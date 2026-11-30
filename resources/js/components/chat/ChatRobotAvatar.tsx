import type { ReactElement } from 'react';
import { Picture } from '@/components/shared/Picture';

interface ChatRobotAvatarProps {
    className?: string;
}

/**
 * The "Homie" robot avatar displayed at the top of the chat.
 * Uses /images/robot.png with responsive sizing.
 */
export default function ChatRobotAvatar({ className = '' }: ChatRobotAvatarProps): ReactElement {
    return (
        <div className={`relative ${className}`}>
            {/* Mobile: smaller robot */}
            <div
                className="absolute left-1/2 z-20 md:hidden"
                style={{ transform: 'translate(calc(-50% - 18px), -2.6rem)' }}
            >
                <Picture
                    src="/images/robot.png"
                    alt="Homie Robot"
                    width={256}
                    height={256}
                    loading="lazy"
                    decoding="async"
                    className="h-16 w-16 object-contain drop-shadow-2xl sm:h-24 sm:w-24"
                />
            </div>
            {/* Desktop: larger robot */}
            <div className="absolute left-1/2 z-20 hidden md:block" style={{ transform: 'translate(-50%, -6.5rem)' }}>
                <Picture
                    src="/images/robot.png"
                    alt="Homie Robot"
                    width={256}
                    height={256}
                    loading="lazy"
                    decoding="async"
                    className="h-28 w-28 object-contain drop-shadow-2xl lg:h-32 lg:w-32"
                />
            </div>
        </div>
    );
}
