import type { ReactElement } from 'react';
const MigrationLoader = ({ isVisible }: { isVisible: boolean }): ReactElement | null => {
    if (!isVisible) return null;

    return (
        <div className="fixed inset-0 z-[9999] flex items-center justify-center bg-black/70 p-4">
            <div className="w-full max-w-md rounded-2xl bg-white p-8 shadow-sm md:max-w-lg md:p-12">
                <div className="flex flex-col items-center space-y-3 text-center">
                    {/* Spinner */}
                    <div className="h-16 w-16 animate-spin rounded-full border-4 border-gray-200 border-t-primary"></div>

                    {/* Title */}
                    <h3 className="text-2xl font-bold text-gray-900 md:text-3xl">Restoring your conversation...</h3>

                    {/* Description */}
                    <p className="text-base text-gray-600 md:text-lg">
                        We're bringing back all your messages. This will just take a moment.
                    </p>

                    {/* Progress Steps */}
                    <div className="w-full space-y-4 pt-4">
                        <div className="flex items-center gap-4 text-left">
                            <div className="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-green-500 font-bold text-white">
                                ✓
                            </div>
                            <span className="font-medium text-gray-900">Account created</span>
                        </div>

                        <div className="flex items-center gap-4 text-left">
                            <div className="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground">
                                <div className="h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent"></div>
                            </div>
                            <span className="font-semibold text-gray-900">Migrating chat history</span>
                        </div>

                        <div className="flex items-center gap-4 text-left opacity-50">
                            <div className="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-gray-300 text-gray-500">
                                ○
                            </div>
                            <span className="text-gray-600">Loading your dashboard</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
};

export default MigrationLoader;
