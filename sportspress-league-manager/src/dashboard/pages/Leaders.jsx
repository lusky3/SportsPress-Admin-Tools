import { useState, useEffect } from '@wordpress/element';
import HelpLink from '../components/HelpLink';
import { fetchLeaders, fetchPenaltyWatch, acknowledgePenalty } from '../lib/api';

const STAT_LABELS = new Map( [
	[ 'p', 'Points' ],
	[ 'ppg', 'Points Per Game' ],
	[ 'g', 'Goals' ],
	[ 'a', 'Assists' ],
	[ 'pim', 'Penalty Minutes' ],
] );
const STAT_ORDER = [ ...STAT_LABELS.keys() ];
const MIN_KNOWN_AGES = 5;

function Board( { statKey, rows, minGp } ) {
	if ( ! rows || rows.length === 0 ) return null;
	const isPpg = statKey === 'ppg';
	return (
		<section className="splm-card">
			<h3>{ STAT_LABELS.get( statKey ) }</h3>
			{ isPpg && minGp > 0 && <p className="splm-muted">Minimum { minGp } games played</p> }
			<div className="splm-table-wrapper">
				<table className="splm-table">
					<thead>
						<tr>
							<th scope="col">#</th>
							<th scope="col">Player</th>
							<th scope="col">Team</th>
							<th scope="col">GP</th>
							{ isPpg && <th scope="col">P</th> }
							<th scope="col">{ isPpg ? 'PPG' : STAT_LABELS.get( statKey ) }</th>
						</tr>
					</thead>
					<tbody>
						{ rows.map( ( row, i ) => (
							<tr key={ row.player_id }>
								<td>{ i + 1 }</td>
								<td>{ row.player }</td>
								<td>{ row.team }</td>
								<td>{ row.gp }</td>
								{ isPpg && <td>{ row.points }</td> }
								<td className="splm-table__pts">{ isPpg ? Number( row.value ).toFixed( 2 ) : row.value }</td>
							</tr>
						) ) }
					</tbody>
				</table>
			</div>
		</section>
	);
}

function formatAge( age ) {
	return age === null || age === undefined ? '\u2014' : Number( age ).toFixed( 1 );
}

function TeamAges( { teamAges, division } ) {
	const allTeams = teamAges?.teams;
	if ( ! Array.isArray( allTeams ) || allTeams.length === 0 ) return null;
	const teams = division ? allTeams.filter( ( t ) => t.division_id === division ) : allTeams;
	const league = ! division ? teamAges.league : null;
	const hasDash = teams.some( ( t ) => t.average_age === null || t.average_age === undefined );
	return (
		<section className="splm-card">
			<h3>Average Team Age</h3>
			<div className="splm-table-wrapper">
				<table className="splm-table">
					<thead>
						<tr>
							<th scope="col">Team</th>
							<th scope="col">Division</th>
							<th scope="col">Avg age</th>
							<th scope="col">Players with known age</th>
						</tr>
					</thead>
					<tbody>
						{ teams.map( ( t ) => (
							<tr key={ t.team_id }>
								<th scope="row">{ t.team }</th>
								<td>{ t.division }</td>
								<td className="splm-table__pts">{ formatAge( t.average_age ) }</td>
								<td>{ t.known } of { t.players }</td>
							</tr>
						) ) }
						{ league && (
							<tr>
								<th scope="row">League</th>
								<td />
								<td className="splm-table__pts">{ formatAge( league.average_age ) }</td>
								<td>{ league.known } of { league.players }</td>
							</tr>
						) }
					</tbody>
				</table>
			</div>
			<p className="splm-muted">Based on date of birth at registration. Regular season only; not affected by the Range or playoff filters.</p>
			{ hasDash && <p className="splm-muted">{ `\u2014 means fewer than ${ MIN_KNOWN_AGES } players on the team have a known age.` }</p> }
		</section>
	);
}

export default function Leaders( { season } ) {
	const [ data, setData ] = useState( null );
	const [ loading, setLoading ] = useState( false );
	const [ error, setError ] = useState( '' );
	const [ division, setDivision ] = useState( 0 );
	const [ windowWeeks, setWindowWeeks ] = useState( 0 );
	const [ includePlayoffs, setIncludePlayoffs ] = useState( false );
	const [ watch, setWatch ] = useState( [] );
	const [ watchReload, setWatchReload ] = useState( 0 );
	const canSeeWatch = window.splmDashboard?.modules?.discipline !== false
		&& window.splmDashboard?.capabilities?.canManage !== false;

	useEffect( () => {
		if ( ! season || ! canSeeWatch ) return undefined;
		let cancelled = false;
		fetchPenaltyWatch( season )
			.then( ( d ) => { if ( ! cancelled ) setWatch( d || [] ); } )
			.catch( () => { if ( ! cancelled ) setWatch( [] ); } );
		return () => { cancelled = true; };
	}, [ season, canSeeWatch, watchReload ] );

	const onAcknowledge = ( row, flag ) => {
		acknowledgePenalty( { player: row.player_id, season, tierKey: flag.tier_key } )
			.then( () => setWatchReload( ( n ) => n + 1 ) )
			.catch( ( err ) => setError( err?.message || 'Could not acknowledge' ) );
	};

	useEffect( () => {
		if ( ! season ) return undefined;
		let cancelled = false;
		setLoading( true );
		setError( '' );
		fetchLeaders( season, { windowWeeks, includePlayoffs } )
			.then( ( d ) => {
				if ( cancelled ) return;
				setData( d );
				setLoading( false );
			} )
			.catch( ( err ) => {
				if ( cancelled ) return;
				setError( err?.message || 'Failed to load leaders' );
				setLoading( false );
			} );
		return () => { cancelled = true; };
	}, [ season, windowWeeks, includePlayoffs ] );

	if ( ! season ) {
		return (
			<div className="splm-leaders">
				<h2>Leaders <HelpLink topic="leaders" /></h2>
				<p className="splm-empty">Select a season to see leaders.</p>
			</div>
		);
	}

	const divisions = data?.divisions || [];
	const active = division
		? divisions.find( ( d ) => d.id === division )?.leaders
		: data?.overall;

	const minGpScope = data?.scope?.ppg_min_gp;
	const divisionMinGp = new Map( Object.entries( minGpScope?.divisions || {} ) );
	const minGp = Number( ( division ? divisionMinGp.get( String( division ) ) : minGpScope?.overall ) || 0 );
	const boards = new Map( Object.entries( active || {} ) );

	return (
		<div className="splm-leaders">
			<h2>Leaders{ data ? ` — ${ data.season.name }` : '' } <HelpLink topic="leaders" /></h2>
			{ error && <div className="splm-alert splm-alert--warning" role="alert">{ error }</div> }

			<section className="splm-card">
				<label htmlFor="splm-leaders-division">Division</label>
				<select
					id="splm-leaders-division"
					className="splm-select"
					value={ division }
					onChange={ ( e ) => setDivision( Number( e.target.value ) ) }
				>
					<option value={ 0 }>All divisions</option>
					{ divisions.map( ( d ) => (
						<option key={ d.id } value={ d.id }>{ d.name }</option>
					) ) }
				</select>

				<label htmlFor="splm-leaders-window">Range</label>
				<select
					id="splm-leaders-window"
					className="splm-select"
					value={ windowWeeks }
					onChange={ ( e ) => setWindowWeeks( Number( e.target.value ) ) }
				>
					<option value={ 0 }>Full season</option>
					<option value={ 4 }>Last 4 weeks</option>
					<option value={ 8 }>Last 8 weeks</option>
				</select>

				<label className="splm-checkbox">
					<input
						type="checkbox"
						checked={ includePlayoffs }
						onChange={ () => setIncludePlayoffs( ( v ) => ! v ) }
					/>
					Include playoff games
				</label>
			</section>

			{ loading && <div className="splm-loading">Loading leaders...</div> }

			{ ! loading && active && STAT_ORDER.every( ( k ) => ! boards.get( k )?.length ) && (
				<section className="splm-card">
					<p className="splm-muted">No player statistics recorded for this selection yet. Leaders appear once game player-stats are entered.</p>
				</section>
			) }

			{ ! loading && active && STAT_ORDER.map( ( k ) => (
				<Board key={ k } statKey={ k } rows={ boards.get( k ) } minGp={ minGp } />
			) ) }

			{ ! loading && <TeamAges teamAges={ data?.team_ages } division={ division } /> }

			{ canSeeWatch && watch.length > 0 && (
				<section className="splm-card">
					<h3>Penalty Watch</h3>
					<div className="splm-table-wrapper">
						<table className="splm-table">
							<thead>
								<tr>
									<th scope="col">Player</th>
									<th scope="col">Team</th>
									<th scope="col">Division</th>
									<th scope="col">Season PIM</th>
									<th scope="col">Recent PIM</th>
									<th scope="col">Flag</th>
									<th scope="col">Action</th>
								</tr>
							</thead>
							<tbody>
								{ watch.map( ( row ) => (
									<tr key={ row.player_id }>
										<td>{ row.player }</td>
										<td>{ row.team }</td>
										<td>{ row.division }</td>
										<td>{ row.season_pim }</td>
										<td>{ row.window_pim }</td>
										<td>
											{ row.flags.map( ( f ) => (
												<span key={ f.tier_key } className={ `splm-badge splm-badge--${ f.severity }` }>
													{ f.tier_key } ({ f.value })
												</span>
											) ) }
										</td>
										<td>
											{ row.flags.map( ( f ) => (
												<button
													type="button"
													key={ f.tier_key }
													className="splm-btn splm-btn--small"
													onClick={ () => onAcknowledge( row, f ) }
												>
													Acknowledge { f.tier_key }
												</button>
											) ) }
										</td>
									</tr>
								) ) }
							</tbody>
						</table>
					</div>
					<p className="splm-muted">Acknowledging records the player’s current total. They reappear here only if they pass it or reach a higher threshold.</p>
				</section>
			) }
		</div>
	);
}
