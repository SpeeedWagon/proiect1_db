// --- DOM Elements ---
const login = document.getElementById("login");
login.disabled = true;
const playButton = document.getElementById("playButton");
const gameModalElement = document.getElementById("gameModal");
const gameBoard = document.getElementById("gameBoard");
const gameCells = document.querySelectorAll(".cell");
const gameStatus = document.getElementById("gameStatus");
const restartButton = document.getElementById("restartButton");
const gameModal = new bootstrap.Modal(gameModalElement); // Bootstrap Modal instance

let board = [];
let currentPlayer = "X";
let gameActive = true;
let lastWinner = null;
const winningConditions = [
	[0, 1, 2],
	[3, 4, 5],
	[6, 7, 8], // Rows
	[0, 3, 6],
	[1, 4, 7],
	[2, 5, 8], // Columns
	[0, 4, 8],
	[2, 4, 6], // Diagonals
];

function initializeGame() {
	board = ["", "", "", "", "", "", "", "", ""];
	currentPlayer = "X";
	gameActive = true;
	lastWinner = null;

	gameStatus.textContent = "Your turn (X)";
	gameCells.forEach((cell) => {
		cell.innerHTML = "";
		cell.disabled = false;
		cell.classList.remove("cell-x", "cell-o");
	});

	updatePlayButtonState();

	console.log("Game Initialized");
}

function updateBoardUI() {
	gameCells.forEach((cell, index) => {
		if (board[index] && cell.innerHTML === "") {
			const span = document.createElement("span");
			span.textContent = board[index];
			cell.innerHTML = ""; 
			cell.appendChild(span);
			cell.classList.add(board[index] === "X" ? "cell-x" : "cell-o");
			cell.disabled = true;
		} else if (!board[index]) {
			cell.innerHTML = "";
			cell.classList.remove("cell-x", "cell-o");
			cell.disabled = !gameActive;
		} else {
			cell.disabled = true;
		}
	});
}

function checkGameStatus() {
	let roundWon = false;
	let winner = null;

	for (let i = 0; i < winningConditions.length; i++) {
		const [a, b, c] = winningConditions[i];
		if (board[a] && board[a] === board[b] && board[a] === board[c]) {
			roundWon = true;
			winner = board[a];
			break;
		}
	}

	if (roundWon) {
		gameActive = false;
		lastWinner = winner;
		gameStatus.textContent = `Player ${winner} Wins!`;
		disableAllCells();
		updatePlayButtonState();
		console.log(`Winner: ${winner}`);
		return true; // Game ended
	}

	if (!board.includes("")) {
		gameActive = false;
		lastWinner = "Draw";
		gameStatus.textContent = "It's a Draw!";
		disableAllCells();
		updatePlayButtonState(); 
		console.log("Draw");
		return true;
	}

	return false; 
}

function disableAllCells() {
	gameCells.forEach((cell) => (cell.disabled = true));
}

function handlePlayerMove(clickedCell, index) {
	if (board[index] !== "" || !gameActive || currentPlayer !== "X") {
		return; 
	}

	board[index] = currentPlayer;
	updateBoardUI();

	if (!checkGameStatus()) {
		currentPlayer = "O";
		gameStatus.textContent = "AI is thinking...";
		gameCells.forEach((cell) => {
			if (!board[cell.dataset.index]) cell.disabled = true;
		});
		setTimeout(triggerAIMove, 500);
	}
}

// AI Move Logic
function handleAIMove() {

	let availableSpots = [];
	for (let i = 0; i < board.length; i++) {
		if (board[i] === "") {
			availableSpots.push(i);
		}
	}

	if (availableSpots.length > 0 && gameActive) {
		const aiMoveIndex = availableSpots[0];
		board[aiMoveIndex] = "O";
		return aiMoveIndex;
	}
	return -1; 
}

function triggerAIMove() {
	if (!gameActive) return;

	const aiMoveIndex = handleAIMove();

	if (aiMoveIndex !== -1) {
		updateBoardUI();

		if (!checkGameStatus()) {
			currentPlayer = "X";
			gameStatus.textContent = "Your turn (X)";
			gameCells.forEach((cell) => {
				if (!board[cell.dataset.index]) {
					cell.disabled = false;
				}
			});
		}
	} else {
		console.log("AI couldn't find a spot - should be Draw?");
		checkGameStatus();
	}
}

function updatePlayButtonState() {
	if (lastWinner === "X") {
		playButton.classList.remove("btn-danger");
		playButton.classList.add("btn-success");
		login.disabled = false;
		restartButton.disabled = true;
		playButton.disabled = true;

		playButton.textContent = "Not a robot";
	} else {
		playButton.classList.remove("btn-success");
		playButton.classList.add("btn-danger");
		playButton.textContent = "Check if you are a robot";
	}
}


gameBoard.addEventListener("click", (event) => {
	const clickedCell = event.target;
	if (clickedCell.classList.contains("cell")) {
		const index = parseInt(clickedCell.dataset.index);
		handlePlayerMove(clickedCell, index);
	}
});

restartButton.addEventListener("click", initializeGame);

gameModalElement.addEventListener("show.bs.modal", initializeGame);
