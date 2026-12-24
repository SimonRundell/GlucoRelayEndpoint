import { useId, useLayoutEffect, useRef } from 'react'

/**
 * Modal replacement for window.confirm(), built on the native <dialog> element
 * so focus trapping, Esc to cancel and the backdrop come from the browser.
 * Render it only while a confirmation is pending; unmounting closes it.
 *
 * @param {object} props
 * @param {string} props.title Short heading, e.g. "Delete device?"
 * @param {string} props.confirmLabel Text for the button that goes ahead
 * @param {() => void} props.onConfirm
 * @param {() => void} props.onCancel Cancel button or Esc
 * @param {import('react').ReactNode} props.children Body text
 */
export default function ConfirmModal({ title, confirmLabel, onConfirm, onCancel, children }) {
  const dialogRef = useRef(null)
  const titleId = useId()
  const bodyId = useId()

  // A layout effect, so close() runs while the dialog is still in the document
  // and the browser can hand focus back to whatever opened it.
  useLayoutEffect(() => {
    const dialog = dialogRef.current
    dialog.showModal()
    return () => dialog.close()
  }, [])

  // The close event is queued, so StrictMode's close-then-reopen delivers one
  // while the dialog is open again. Only a dialog that stayed closed counts.
  function handleClose() {
    if (!dialogRef.current?.open) onCancel()
  }

  return (
    <dialog
      ref={dialogRef}
      className="modal"
      aria-labelledby={titleId}
      aria-describedby={bodyId}
      onClose={handleClose}
    >
      <h2 id={titleId} className="card-title">
        {title}
      </h2>
      <p id={bodyId}>{children}</p>
      <div className="modal__actions">
        {/* Cancel comes first so it takes initial focus: Enter does nothing destructive. */}
        <button type="button" className="btn btn--secondary" onClick={onCancel}>
          Cancel
        </button>
        <button type="button" className="btn btn--danger" onClick={onConfirm}>
          {confirmLabel}
        </button>
      </div>
    </dialog>
  )
}
