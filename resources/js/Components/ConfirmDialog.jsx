import DangerButton from '@/Components/DangerButton';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import { useTranslation } from '@/i18n/I18nProvider';
import {
    Dialog,
    DialogPanel,
    DialogTitle,
    Transition,
    TransitionChild,
} from '@headlessui/react';

/**
 * Asks before an irreversible action. While `processing` the dialog cannot
 * be dismissed, so a double click cannot submit twice.
 */
export default function ConfirmDialog({
    open,
    title,
    message,
    confirmLabel,
    cancelLabel,
    danger = false,
    processing = false,
    onConfirm,
    onCancel,
}) {
    const { t } = useTranslation();
    const ConfirmButton = danger ? DangerButton : PrimaryButton;

    return (
        <Transition show={open} leave="duration-200">
            <Dialog
                as="div"
                className="relative z-50"
                onClose={processing ? () => {} : onCancel}
            >
                <TransitionChild
                    enter="ease-out duration-200"
                    enterFrom="opacity-0"
                    enterTo="opacity-100"
                    leave="ease-in duration-150"
                    leaveFrom="opacity-100"
                    leaveTo="opacity-0"
                >
                    <div
                        className="fixed inset-0 bg-gray-500/75"
                        aria-hidden="true"
                    />
                </TransitionChild>

                <div className="fixed inset-0 flex items-center justify-center p-4">
                    <TransitionChild
                        enter="ease-out duration-200"
                        enterFrom="opacity-0 scale-95"
                        enterTo="opacity-100 scale-100"
                        leave="ease-in duration-150"
                        leaveFrom="opacity-100 scale-100"
                        leaveTo="opacity-0 scale-95"
                    >
                        <DialogPanel className="w-full max-w-md rounded-lg bg-white p-6 shadow-xl">
                            <DialogTitle className="text-lg font-medium text-gray-900">
                                {title}
                            </DialogTitle>

                            {message && (
                                <p className="mt-2 text-sm text-gray-600">
                                    {message}
                                </p>
                            )}

                            <div className="mt-6 flex justify-end gap-3">
                                <SecondaryButton
                                    onClick={onCancel}
                                    disabled={processing}
                                >
                                    {cancelLabel ?? t('Cancel')}
                                </SecondaryButton>

                                <ConfirmButton
                                    type="button"
                                    onClick={onConfirm}
                                    disabled={processing}
                                >
                                    {confirmLabel ?? t('Confirm')}
                                </ConfirmButton>
                            </div>
                        </DialogPanel>
                    </TransitionChild>
                </div>
            </Dialog>
        </Transition>
    );
}
