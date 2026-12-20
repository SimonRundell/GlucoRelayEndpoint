import { version } from '../../package.json'

/**
 * App identity, licence, and the medical disclaimer for the whole GlucoRelay
 * system (the Android app and this dashboard) - always reachable here, not
 * just mentioned in the repo's docs. Mirrors the Android app's own About screen.
 */
export default function AboutPage() {
  return (
    <div className="card">
      <img className="logo" src="/favicon.svg" alt="GlucoRelay Logo" />
      <h2 className="card-title">GlucoRelay</h2>
      <p className="muted-text">Dashboard version {version}</p>
      <p>By Simon Rundell (<a href="mailto:simon@rundell.org.uk">simon@rundell.org.uk</a>) of CodeMonkey Design (<a href="https://codemonkey.design" target="_blank" rel="noreferrer">https://codemonkey.design</a>)< /p>

      <h3>Medical disclaimer</h3>
      <p>
        GlucoRelay (the Android app and this dashboard) is an observational data relay only. It is
        not a certified medical device and must never be used to make treatment, dosing, or any
        other diabetes management decision. Always consult your diabetes care team or another
        qualified medical professional before acting on any data shown here. The author accepts no
        responsibility for actions taken on the basis of information displayed in this system.
      </p>

      <h3>Licence</h3>
      <p>
        Released under Creative Commons Attribution-NonCommercial-ShareAlike 4.0 International (CC
        BY-NC-SA 4.0): you may share and adapt this project with attribution, for non-commercial
        purposes only, and any adaptation must be shared under the same licence.
      </p>
      <p>
        Full terms:{' '}
        <a href="https://creativecommons.org/licenses/by-nc-sa/4.0/" target="_blank" rel="noreferrer">
          creativecommons.org/licenses/by-nc-sa/4.0
        </a>
      </p>
      <a href="https://creativecommons.org/licenses/by-nc-sa/4.0/" target="_blank" rel="noreferrer">
        <img className="cc-badge" src="/CC_BY_NC_SA.png" alt="Creative Commons BY-NC-SA 4.0" />
      </a>

      <h3>Support the project</h3>
      <p>If you find GlucoRelay useful, you can help cover its running costs with a small donation.</p>
      <a
        className="bmc-link"
        href="https://buymeacoffee.com/simonrundell"
        target="_blank"
        rel="noreferrer"
      >
        <img className="bmc-logo" src="/BuyMeACoffee.png" alt="Buy me a coffee" />
      </a>
    </div>
  )
}
